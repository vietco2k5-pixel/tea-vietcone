<?php

namespace App\Domain\Catalog;

use App\Domain\Audit\Audit;
use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Inventory\InventoryService;
use App\Domain\Inventory\StockLevel;
use App\Support\VietnameseText;
use Illuminate\Support\Facades\DB;

/**
 * Nạp danh mục và sản phẩm từ database/data/catalog.json (mỗi mã một sản phẩm). Chạy lại nhiều lần không tạo trùng
 * và không ghi đè sản phẩm quản trị viên đã sửa: mã đã có thì bỏ qua.
 * Ngoại lệ: mã nằm ở sản phẩm đã ngừng bán và không còn ảnh nào xem được (sản phẩm mẫu cũ) thì được làm mới, giữ tồn kho và đơn cũ.
 */
class CatalogLoader
{
    public function __construct(private InventoryService $inventory) {}

    /** @return array{created: list<string>, restored: list<string>, skipped: list<string>} danh sách mã */
    public function load(): array
    {
        $data = json_decode((string) file_get_contents(database_path('data/catalog.json')), true, flags: JSON_THROW_ON_ERROR);
        $result = ['created' => [], 'restored' => [], 'skipped' => []];
        $categories = [];
        foreach ($data['categories'] as $c) {
            $categories[$c['name']] = Category::query()->firstOrCreate(['slug' => VietnameseText::slug($c['name'])], [
                'name' => $c['name'], 'description' => $c['description'], 'is_active' => true,
                'sort_order' => $c['sort_order'], 'image_path' => "categories/{$c['tea_type']}.jpg",
            ])->id;
        }
        foreach ($data['products'] as $p) {
            $outcome = DB::transaction(fn () => $this->loadOne($p, $categories[$p['category']]));
            $result[$outcome][] = $p['variants'][0]['sku'];
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $p
     * @return 'created'|'restored'|'skipped'
     */
    private function loadOne(array $p, int $categoryId): string
    {
        $v = $p['variants'][0];
        $variant = ProductVariant::query()->with('product.images')->where('sku', $v['sku'])->lockForUpdate()->first();
        $old = $variant?->product;
        if ($old && ! $this->isRetiredSample($old)) {
            return 'skipped';
        }

        // Sản phẩm mẫu cũ gộp nhiều mã: mã này tách sang sản phẩm mới. Chỉ còn một mã thì làm mới ngay trên sản phẩm cũ.
        $product = $old && $old->variants()->count() === 1 ? $old : new Product(['slug' => ProductAdminService::uniqueSlug(Product::class, $p['name'])]);
        $product->fill([
            'category_id' => $categoryId,
            'origin' => $p['origin'] ?? 'Thái Nguyên, Việt Nam',
            'traceability' => $p['traceability'] ?? null,
            'status' => ProductStatus::Active->value,
        ] + array_intersect_key($p, array_flip([
            'name', 'tea_type', 'short_description', 'description', 'taste', 'astringency', 'purposes',
            'brewing_guide', 'storage_guide', 'is_featured',
        ])))->save();

        $variant ??= new ProductVariant(['sku' => $v['sku']]);
        $variant->product_id = $product->id;
        $variant->fill(['weight_g' => $v['weight_g'], 'packaging' => $v['packaging'], 'price' => $v['price'], 'status' => 'active', 'sort_order' => 0])->save();
        if ($v['stock'] > 0 && ! StockLevel::query()->where('variant_id', $variant->id)->exists()) {
            $this->inventory->receive($variant, $v['stock'], 'Tồn đầu kỳ', null);
        }

        $product->images()->delete();
        foreach ($v['images'] as $i => $file) {
            $product->images()->create([
                'disk' => 'static', 'path' => "products/{$file}", 'alt' => $product->name, 'is_primary' => $i === 0, 'sort_order' => $i,
            ]);
        }
        Audit::record('product.loaded', $product, ['sku' => $v['sku'], 'name' => $product->name]);

        return $old ? 'restored' : 'created';
    }

    private function isRetiredSample(Product $product): bool
    {
        return $product->status === ProductStatus::Inactive && $product->images->every->isMissing();
    }
}
