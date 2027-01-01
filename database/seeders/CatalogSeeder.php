<?php

namespace Database\Seeders;

use App\Domain\Catalog\Category;
use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductVariant;
use App\Domain\Inventory\InventoryService;
use App\Domain\Inventory\StockLevel;
use App\Support\StaticImage;
use App\Support\VietnameseText;
use Illuminate\Database\Seeder;

/** Nạp catalog từ database/data/catalog.json (xuất từ Excel bằng tools/excel_to_json.py). Chạy lại không tạo trùng. */
class CatalogSeeder extends Seeder
{
    public function run(InventoryService $inventory): void
    {
        $data = json_decode(file_get_contents(database_path('data/catalog.json')), true);
        $categories = [];
        foreach ($data['categories'] as $c) {
            $categories[$c['name']] = Category::updateOrCreate(['slug' => VietnameseText::slug($c['name'])], [
                'name' => $c['name'], 'description' => $c['description'], 'is_active' => true,
                'sort_order' => $c['sort_order'], 'image_path' => "categories/{$c['tea_type']}.jpg",
            ]);
        }

        foreach ($data['products'] as $p) {
            $product = Product::firstOrNew(['slug' => VietnameseText::slug($p['name'])]);
            $product->fill([
                'category_id' => $categories[$p['category']]->id,
                'name' => $p['name'],
                'tea_type' => $p['tea_type'],
                'short_description' => $p['short_description'],
                'description' => $p['description'],
                'taste' => $p['taste'],
                'astringency' => $p['astringency'],
                'purposes' => $p['purposes'],
                'brewing_guide' => $p['brewing_guide'],
                'storage_guide' => $p['storage_guide'],
                'status' => 'active',
                'is_featured' => $p['is_featured'],
            ])->save();

            $sort = 0;
            foreach ($p['variants'] as $v) {
                $variant = ProductVariant::firstOrNew(['sku' => $v['sku']]);
                $variant->product_id = $product->id;
                $variant->fill([
                    'weight_g' => $v['weight_g'], 'packaging' => $v['packaging'], 'price' => $v['price'],
                    'status' => 'active', 'sort_order' => $sort++,
                ])->save();

                if (! StockLevel::where('variant_id', $variant->id)->exists() && $v['stock'] > 0) {
                    $inventory->receive($variant, $v['stock'], 'Tồn đầu kỳ (dữ liệu thử nghiệm)', null);
                }

                foreach ($v['images'] as $i => $file) {
                    if (! StaticImage::exists("products/{$file}")) {
                        continue;
                    }
                    $product->images()->firstOrCreate(['disk' => 'static', 'path' => "products/{$file}"], [
                        'alt' => $product->name.' '.$v['weight_g'].'g',
                        'is_primary' => $sort === 1 && $i === 0,
                        'sort_order' => ($sort - 1) * 2 + $i,
                    ]);
                }
            }
        }
    }
}
