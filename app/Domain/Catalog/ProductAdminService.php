<?php

namespace App\Domain\Catalog;

use App\Domain\Audit\Audit;
use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Order;
use App\Domain\Order\OrderItem;
use App\Domain\Returns\ReturnRequest;
use App\Domain\Returns\ReturnService;
use App\Support\StaticImage;
use App\Support\VietnameseText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ProductAdminService
{
    public static function uniqueSlug(string $modelClass, string $source, ?int $ignoreId = null): string
    {
        $base = VietnameseText::slug($source) ?: 'muc';
        $slug = $base;
        $i = 2;
        while ($modelClass::where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    public function createCategory(array $data): Category
    {
        $data['slug'] = self::uniqueSlug(Category::class, $data['slug'] ?? $data['name']);
        $category = Category::create($data);
        Audit::record('category.created', $category, $data);

        return $category;
    }

    public function updateCategory(Category $category, array $data): Category
    {
        unset($data['slug']);
        $category->update($data);
        Audit::record('category.updated', $category, $category->getChanges());

        return $category;
    }

    public function deleteCategory(Category $category): void
    {
        if ($category->products()->exists()) {
            throw ValidationException::withMessages(['category' => 'Danh mục đang có sản phẩm, chỉ có thể tắt hiển thị.']);
        }
        Audit::record('category.deleted', $category, ['name' => $category->name]);
        $category->delete();
    }

    public function createProduct(array $data): Product
    {
        $data['slug'] = self::uniqueSlug(Product::class, $data['slug'] ?? $data['name']);
        $product = Product::create($data);
        Audit::record('product.created', $product, $data);

        return $product;
    }

    public function updateProduct(Product $product, array $data): Product
    {
        unset($data['slug']);
        $product->update($data);
        Audit::record('product.updated', $product, $product->getChanges());

        return $product;
    }

    /**
     * Gỡ nhiều sản phẩm khỏi cửa hàng: chưa có đơn thì xóa hẳn, đã có đơn thì chuyển "Ngừng bán" để giữ lịch sử đơn và thống kê.
     * $permanent: xóa hẳn cả sản phẩm đã có đơn. Đơn cũ vẫn giữ tên, giá, số lượng đã chụp lúc đặt (variant_id về null).
     * Sản phẩm nằm trong đơn thật còn đang xử lý hoặc còn hạn trả hàng thì vẫn chỉ ngừng bán, vì các bước đó cần biến thể.
     *
     * @param  list<int>  $ids
     * @return array{deleted: int, deactivated: int}
     */
    public function removeProducts(array $ids, bool $permanent = false): array
    {
        $result = ['deleted' => 0, 'deactivated' => 0];
        $files = [];
        DB::transaction(function () use ($ids, $permanent, &$result, &$files) {
            foreach (Product::with(['images', 'variants'])->whereKey($ids)->lockForUpdate()->get() as $product) {
                $items = OrderItem::whereIn('variant_id', $product->variants->modelKeys());
                if ($permanent ? $items->whereHas('order', $this->needsVariant(...))->exists() : $items->exists()) {
                    if ($product->status !== ProductStatus::Inactive) {
                        $this->updateProduct($product, ['status' => ProductStatus::Inactive->value]);
                    }
                    $result['deactivated']++;

                    continue;
                }
                array_push($files, ...$product->images->where('disk', '!=', 'static')->all());
                Audit::record('product.deleted', $product, ['name' => $product->name, 'skus' => $product->variants->pluck('sku')->all()]);
                $product->delete();
                $result['deleted']++;
            }
        });
        foreach ($files as $image) {
            Storage::disk($image->disk)->delete($image->path);
        }

        return $result;
    }

    /**
     * Đơn thật còn cần biến thể để xuất kho, nhận hàng hoàn hoặc trả hàng. Đơn của khách mẫu (@example.invalid) không tính.
     *
     * @param  Builder<Order>  $q
     */
    private function needsVariant(Builder $q): void
    {
        $q->whereDoesntHave('user', fn ($u) => $u->where('email', 'like', '%@example.invalid'))->where(fn ($w) => $w
            ->whereNotIn('status', [OrderStatus::Completed, OrderStatus::Cancelled, OrderStatus::Returned])
            ->orWhere(fn ($c) => $c->where('status', OrderStatus::Completed)
                ->whereRaw('COALESCE(delivery_completed_at, completed_at) > ?', [now()->subHours(ReturnService::WINDOW_HOURS)]))
            ->orWhereIn('id', ReturnRequest::query()->whereIn('status', ['pending', 'approved'])->select('order_id')));
    }

    public function createVariant(Product $product, array $data): ProductVariant
    {
        $variant = $product->variants()->create($data);
        Audit::record('variant.created', $variant, $data);

        return $variant;
    }

    public function updateVariant(ProductVariant $variant, array $data): ProductVariant
    {
        $variant->update($data);
        Audit::record('variant.updated', $variant, $variant->getChanges());

        return $variant;
    }

    /** Gắn ảnh có sẵn trong repo (public/images/products) cho sản phẩm. */
    public function addLibraryImage(Product $product, string $path, ?string $alt = null): ProductImage
    {
        if (! in_array($path, StaticImage::productLibrary(), true)) {
            throw ValidationException::withMessages(['library' => 'Không tìm thấy ảnh này trong public/images/products.']);
        }
        if ($product->images()->where(['disk' => 'static', 'path' => $path])->exists()) {
            throw ValidationException::withMessages(['library' => 'Sản phẩm đã có ảnh này.']);
        }

        return $this->attachImage($product, 'static', $path, $alt);
    }

    public function addImage(Product $product, UploadedFile $file, ?string $alt = null): ProductImage
    {
        $disk = config('filesystems.product_images', 'public');
        $localDisk = in_array(config("filesystems.disks.{$disk}.driver"), ['local', null], true);
        if ($localDisk && ! config('filesystems.allow_local_product_images')) {
            throw ValidationException::withMessages([
                'image' => 'Chưa cấu hình kho lưu ảnh lâu dài (PRODUCT_IMAGE_DISK=s3). Bạn có thể chép ảnh vào public/images/products trong repo, deploy rồi bấm "Chọn ảnh trong repo".',
            ]);
        }
        $path = $file->store('products', $disk);

        return $this->attachImage($product, $disk, $path, $alt);
    }

    private function attachImage(Product $product, string $disk, string $path, ?string $alt): ProductImage
    {
        return DB::transaction(function () use ($product, $disk, $path, $alt) {
            $isFirst = ! $product->images()->exists();
            $image = $product->images()->create([
                'disk' => $disk, 'path' => $path, 'alt' => $alt, 'is_primary' => $isFirst,
                'sort_order' => (int) $product->images()->max('sort_order') + 1,
            ]);
            Audit::record('product_image.created', $image, ['product_id' => $product->id, 'path' => $path]);

            return $image;
        });
    }

    public function setPrimaryImage(ProductImage $image): void
    {
        DB::transaction(function () use ($image) {
            ProductImage::where('product_id', $image->product_id)->update(['is_primary' => false]);
            $image->forceFill(['is_primary' => true])->save();
        });
        Audit::record('product_image.primary', $image);
    }

    public function deleteImage(ProductImage $image): void
    {
        if ($image->disk !== 'static') {
            Storage::disk($image->disk)->delete($image->path);
        }
        Audit::record('product_image.deleted', $image, ['path' => $image->path]);
        $image->delete();
        if ($image->is_primary) {
            ProductImage::where('product_id', $image->product_id)->orderBy('sort_order')->first()?->forceFill(['is_primary' => true])->save();
        }
    }
}
