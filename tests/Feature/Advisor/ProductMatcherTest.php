<?php

namespace Tests\Feature\Advisor;

use App\Domain\Advisor\Criteria;
use App\Domain\Advisor\ProductMatcher;
use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('FR-11')]
class ProductMatcherTest extends TestCase
{
    use RefreshDatabase;

    private function variant(array $product = [], array $variant = [], int $stock = 10): ProductVariant
    {
        $p = Product::factory()->create($product);
        $v = ProductVariant::factory()->for($p)->create($variant);
        DB::table('stock_levels')->insert(['variant_id' => $v->id, 'on_hand' => $stock, 'reserved' => 0, 'low_stock_threshold' => 1, 'updated_at' => now()]);

        return $v;
    }

    public function test_never_returns_out_of_stock_inactive_or_over_budget(): void
    {
        $ok = $this->variant([], ['price' => 90000]);
        $this->variant([], ['price' => 90000], 0);
        $this->variant([], ['price' => 90000, 'status' => 'inactive']);
        $this->variant(['status' => 'inactive'], ['price' => 90000]);
        $this->variant([], ['price' => 150000]);

        $ids = collect((new ProductMatcher)->match(new Criteria(maxBudget: 100000)))->map(fn ($m) => $m->variant->id)->all();
        $this->assertSame([$ok->id], $ids);
    }

    public function test_one_variant_per_product_max_three(): void
    {
        $first = $this->variant([], ['price' => 50000]);
        $extra = ProductVariant::factory()->for($first->product)->create(['price' => 60000]);
        DB::table('stock_levels')->insert(['variant_id' => $extra->id, 'on_hand' => 5, 'reserved' => 0, 'low_stock_threshold' => 1, 'updated_at' => now()]);
        foreach (range(1, 4) as $i) {
            $this->variant([], ['price' => 70000 + $i]);
        }

        $matches = (new ProductMatcher)->match(new Criteria(maxBudget: 500000));
        $this->assertCount(3, $matches);
        $products = collect($matches)->map(fn ($m) => $m->variant->product_id);
        $this->assertSame($products->unique()->count(), $products->count());
        $this->assertNotEmpty($matches[0]->reasons);
    }

    public function test_low_astringency_preferred(): void
    {
        $this->variant(['astringency' => 4], ['price' => 50000]);
        $soft = $this->variant(['astringency' => 1, 'taste' => 'diu'], ['price' => 80000]);

        $matches = (new ProductMatcher)->match(new Criteria(maxAstringency: 2));
        $this->assertSame($soft->id, $matches[0]->variant->id);
    }

    public function test_hard_filters_on_type_packaging_weight(): void
    {
        $want = $this->variant(['tea_type' => 'non_tom'], ['packaging' => 'hop', 'weight_g' => 100]);
        $this->variant(['tea_type' => 'non_tom'], ['packaging' => 'goi', 'weight_g' => 100]);
        $this->variant(['tea_type' => 'moc_cau'], ['packaging' => 'hop', 'weight_g' => 100]);

        $ids = collect((new ProductMatcher)->match(new Criteria(teaType: 'non_tom', packaging: 'hop', weightG: 100)))->map(fn ($m) => $m->variant->id)->all();
        $this->assertSame([$want->id], $ids);
    }

    public function test_no_match_returns_empty(): void
    {
        $this->variant([], ['price' => 50000]);
        $this->assertSame([], (new ProductMatcher)->match(new Criteria(maxBudget: 1)));
    }
}
