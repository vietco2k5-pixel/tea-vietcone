<?php

namespace Tests\Feature\Catalog;

use App\Domain\Catalog\CatalogLoader;
use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductImage;
use App\Domain\Catalog\ProductVariant;
use App\Domain\Inventory\InventoryService;
use App\Domain\Inventory\StockMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoadProductsTest extends TestCase
{
    use RefreshDatabase;

    public function test_running_twice_adds_nothing(): void
    {
        $this->artisan('shop:load-products')->expectsOutputToContain('Thêm mới: 48')->assertSuccessful();
        $counts = [Product::count(), ProductVariant::count(), ProductImage::count(), StockMovement::count()];
        $this->artisan('shop:load-products')->expectsOutputToContain('Bỏ qua: 48')->assertSuccessful();

        $this->assertSame([48, 48, 104, 48], $counts);
        $this->assertSame($counts, [Product::count(), ProductVariant::count(), ProductImage::count(), StockMovement::count()]);
    }

    public function test_keeps_admin_edits_and_retired_products(): void
    {
        $loader = app(CatalogLoader::class);
        $loader->load();
        $edited = ProductVariant::where('sku', 'TC041')->sole();
        $edited->update(['price' => 45000]);
        $edited->product->update(['name' => 'Chè búp nhà làm']);
        $retired = ProductVariant::where('sku', 'TC042')->sole()->product;
        $retired->update(['status' => 'inactive']);

        $loader->load();

        $this->assertSame(45000, $edited->fresh()->price);
        $this->assertSame('Chè búp nhà làm', $edited->product->fresh()->name);
        $this->assertSame('inactive', $retired->fresh()->status->value);
    }

    public function test_splits_old_sample_product_and_keeps_variant_and_stock(): void
    {
        $old = Product::factory()->create(['name' => 'Chè móc câu đặc biệt', 'slug' => 'che-moc-cau-dac-biet', 'status' => 'inactive']);
        $old->images()->create(['disk' => 'static', 'path' => 'products/TC001-01.jpg', 'is_primary' => true]);
        $a = ProductVariant::factory()->for($old)->create(['sku' => 'TC001', 'status' => 'inactive']);
        $b = ProductVariant::factory()->for($old)->create(['sku' => 'TC003']);
        app(InventoryService::class)->receive($a, 7, null, null);

        $r = app(CatalogLoader::class)->load();

        $this->assertSame(['TC001', 'TC003'], $r['restored']);
        $this->assertCount(46, $r['created']);
        $this->assertSame(48, Product::visible()->count());
        $this->assertSame(48, Product::count());
        $this->assertNotSame($a->fresh()->product_id, $b->fresh()->product_id);
        $this->assertSame('Chè móc câu đặc biệt 200g', $a->fresh()->product->name);
        $this->assertSame('Chè móc câu đặc biệt 100g', $b->fresh()->product->name);
        $this->assertSame(7, $a->fresh()->stock->on_hand);
        $this->assertCount(0, ProductImage::all()->filter->isMissing());
    }

    public function test_active_product_using_the_code_is_left_alone(): void
    {
        $mine = Product::factory()->create();
        ProductVariant::factory()->for($mine)->create(['sku' => 'TC001', 'price' => 99000]);

        $r = app(CatalogLoader::class)->load();

        $this->assertSame(['TC001'], $r['skipped']);
        $this->assertSame($mine->name, $mine->fresh()->name);
        $this->assertSame(99000, ProductVariant::where('sku', 'TC001')->sole()->price);
    }
}
