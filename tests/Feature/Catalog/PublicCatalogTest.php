<?php

namespace Tests\Feature\Catalog;

use App\Domain\Catalog\Category;
use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** FR-02, FR-03, FR-04; UC-04, UC-05 */
#[Group('FR-02')]
#[Group('FR-03')]
#[Group('FR-04')]
class PublicCatalogTest extends TestCase
{
    use RefreshDatabase;

    private function product(array $attrs = [], array $variants = [['price' => 100000]], ?Category $category = null): Product
    {
        $product = Product::factory()->for($category ?? Category::factory()->create())->create($attrs);
        foreach ($variants as $v) {
            ProductVariant::factory()->for($product)->create($v);
        }

        return $product;
    }

    public function test_search_matches_without_diacritics(): void
    {
        $this->product(['name' => 'Móc câu đặc biệt']);
        $this->product(['name' => 'Nõn tôm thượng hạng']);

        $this->getJson('/api/v1/products?q=moc cau')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Móc câu đặc biệt');
        $this->getJson('/api/v1/products?q='.urlencode('Nõn Tôm'))->assertJsonCount(1, 'data');
    }

    public function test_card_lists_options_for_quick_add(): void
    {
        $this->product(['name' => 'A', 'short_description' => 'Vị đậm'], [
            ['price' => 250000, 'weight_g' => 500], ['price' => 60000, 'weight_g' => 100],
        ]);

        $this->getJson('/api/v1/products')->assertOk()
            ->assertJsonPath('data.0.short_description', 'Vị đậm')
            ->assertJsonCount(2, 'data.0.options')
            ->assertJsonPath('data.0.options.0.price', 60000)
            ->assertJsonPath('data.0.options.0.in_stock', false)
            ->assertJsonPath('data.0.options.1.weight_g', 500);
    }

    public function test_price_filter_uses_variant_prices(): void
    {
        $this->product(['name' => 'A'], [['price' => 60000], ['price' => 250000]]);

        $this->getJson('/api/v1/products?max_price=100000')->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.min_price', 60000)->assertJsonPath('data.0.max_price', 250000);
        $this->getJson('/api/v1/products?min_price=300000')->assertJsonCount(0, 'data');
    }

    public function test_filter_by_packaging_and_purpose(): void
    {
        $this->product(['name' => 'Hộp quà', 'purposes' => ['qua_bieu']], [['packaging' => 'hop']]);
        $this->product(['name' => 'Gói quà', 'purposes' => ['qua_bieu']], [['packaging' => 'goi']]);
        $this->product(['name' => 'Hộp thường', 'purposes' => ['uong_hang_ngay']], [['packaging' => 'hop']]);

        $this->getJson('/api/v1/products?packaging=hop&purpose=qua_bieu')
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Hộp quà');
    }

    public function test_filter_by_category_weight_and_tea_type(): void
    {
        $cat = Category::factory()->create(['slug' => 'moc-cau']);
        $this->product(['name' => 'M1', 'tea_type' => 'moc_cau'], [['weight_g' => 200]], $cat);
        $this->product(['name' => 'M2', 'tea_type' => 'moc_cau'], [['weight_g' => 500]], $cat);
        $this->product(['name' => 'N1', 'tea_type' => 'non_tom'], [['weight_g' => 200]]);

        $this->getJson('/api/v1/products?category=moc-cau&weight=200')->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'M1');
        $this->getJson('/api/v1/products?tea_type=non_tom')->assertJsonCount(1, 'data');
    }

    public function test_sort_price_asc_orders_by_min_price(): void
    {
        $this->product(['name' => 'Đắt'], [['price' => 500000]]);
        $this->product(['name' => 'Rẻ'], [['price' => 50000], ['price' => 900000]]);
        $this->product(['name' => 'Vừa'], [['price' => 150000]]);

        $names = collect($this->getJson('/api/v1/products?sort=price_asc')->json('data'))->pluck('name')->all();
        $this->assertSame(['Rẻ', 'Vừa', 'Đắt'], $names);
        $names = collect($this->getJson('/api/v1/products?sort=price_desc')->json('data'))->pluck('name')->all();
        $this->assertSame(['Đắt', 'Vừa', 'Rẻ'], $names);
    }

    public function test_inactive_product_is_hidden_from_public_detail(): void
    {
        $inactive = $this->product(['status' => 'inactive', 'slug' => 'an-1']);
        $offCat = $this->product(['slug' => 'an-2'], category: Category::factory()->create(['is_active' => false]));
        $noVariant = $this->product(['slug' => 'an-3'], [['status' => 'inactive']]);
        $this->product(['slug' => 'hien']);

        foreach (['an-1', 'an-2', 'an-3'] as $slug) {
            $this->getJson("/api/v1/products/{$slug}")->assertNotFound();
        }
        $this->getJson('/api/v1/products/hien')->assertOk();
        $this->getJson('/api/v1/products')->assertJsonCount(1, 'data');
    }

    public function test_detail_lists_active_variants_with_availability(): void
    {
        $p = $this->product(['slug' => 'moc-cau'], [['sku' => 'TC001', 'price' => 60000], ['sku' => 'TC003', 'price' => 35000], ['sku' => 'TC099', 'status' => 'inactive']]);
        $v = $p->variants()->where('sku', 'TC001')->first();
        DB::table('stock_levels')->insert(['variant_id' => $v->id, 'on_hand' => 5, 'reserved' => 2, 'low_stock_threshold' => 10, 'updated_at' => now()]);

        $res = $this->getJson('/api/v1/products/moc-cau')->assertOk();
        $variants = collect($res->json('data.variants'))->keyBy('sku');
        $this->assertCount(2, $variants);
        $this->assertSame(3, $variants['TC001']['available']);
        $this->assertTrue($variants['TC001']['in_stock']);
        $this->assertSame(0, $variants['TC003']['available']);
        $this->assertFalse($variants['TC003']['in_stock']);
        $res->assertJsonPath('data.in_stock', true);
    }

    public function test_in_stock_filter_excludes_sold_out_products(): void
    {
        $this->product(['name' => 'Hết hàng']);
        $p = $this->product(['name' => 'Còn hàng']);
        DB::table('stock_levels')->insert(['variant_id' => $p->variants()->first()->id, 'on_hand' => 3, 'reserved' => 0, 'low_stock_threshold' => 10, 'updated_at' => now()]);

        $this->getJson('/api/v1/products?in_stock=1')->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Còn hàng');
    }

    public function test_categories_list_only_active_with_visible_products(): void
    {
        $withProducts = Category::factory()->create(['name' => 'Móc câu']);
        $this->product(category: $withProducts);
        Category::factory()->create(['name' => 'Trống']);
        Category::factory()->create(['name' => 'Tắt', 'is_active' => false]);

        $this->getJson('/api/v1/categories')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Móc câu')->assertJsonPath('data.0.product_count', 1);
    }

    public function test_related_products_same_category_max_4(): void
    {
        $cat = Category::factory()->create();
        $main = $this->product(['slug' => 'chinh'], category: $cat);
        for ($i = 0; $i < 5; $i++) {
            $this->product(category: $cat);
        }
        $this->product();

        $ids = collect($this->getJson('/api/v1/products/chinh/related')->assertOk()->json('data'))->pluck('id');
        $this->assertCount(4, $ids);
        $this->assertNotContains($main->id, $ids);
    }

    public function test_per_page_is_capped_at_48(): void
    {
        $this->getJson('/api/v1/products?per_page=500')->assertOk()->assertJsonPath('meta.per_page', 48);
    }
}
