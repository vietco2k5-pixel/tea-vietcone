<?php

namespace Tests\Feature\Advisor;

use App\Domain\Advisor\Criteria;
use App\Domain\Advisor\Personalization\TasteProfile;
use App\Domain\Advisor\ProductMatcher;
use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('FR-11')]
class PersonalizationTest extends TestCase
{
    use RefreshDatabase;

    private function stocked(array $product, int $price = 100000, int $stock = 10): ProductVariant
    {
        $p = Product::factory()->create($product);
        $v = ProductVariant::factory()->for($p)->create(['price' => $price]);
        DB::table('stock_levels')->insert(['variant_id' => $v->id, 'on_hand' => $stock, 'reserved' => 0, 'low_stock_threshold' => 1, 'updated_at' => now()]);

        return $v;
    }

    private function completedPurchase(User $u, ProductVariant $v, string $status = 'completed', ?\DateTimeInterface $at = null): void
    {
        $at ??= now();
        $id = DB::table('orders')->insertGetId([
            'order_code' => 'DH'.uniqid(), 'user_id' => $u->id, 'status' => $status, 'payment_method' => 'cod', 'payment_status' => 'paid',
            'subtotal' => $v->price, 'shipping_fee' => 0, 'total_amount' => $v->price, 'recipient_name' => 'A', 'recipient_phone' => '0900000000',
            'shipping_address' => 'x', 'province_code' => '19', 'completed_at' => $status === 'completed' ? $at : null, 'created_at' => $at, 'updated_at' => $at,
        ]);
        DB::table('order_items')->insert(['order_id' => $id, 'variant_id' => $v->id, 'sku' => $v->sku, 'product_name' => 'x', 'variant_label' => 'x', 'unit_price' => $v->price, 'quantity' => 1, 'line_total' => $v->price]);
    }

    public function test_view_is_recorded_once_per_hour(): void
    {
        $v = $this->stocked(['tea_type' => 'non_tom']);
        $u = User::factory()->create();
        $this->withHeader('Referer', 'http://localhost');

        $this->getJson("/api/v1/products/{$v->product->slug}")->assertOk();
        $this->assertDatabaseCount('product_views', 0);

        $this->actingAs($u);
        $this->getJson("/api/v1/products/{$v->product->slug}")->assertOk();
        $this->getJson("/api/v1/products/{$v->product->slug}")->assertOk();
        $this->assertDatabaseCount('product_views', 1);

        $this->travel(61)->minutes();
        $this->getJson("/api/v1/products/{$v->product->slug}")->assertOk();
        $this->assertDatabaseCount('product_views', 2);
    }

    public function test_profile_weights_purchases_over_views(): void
    {
        $moc = $this->stocked(['tea_type' => 'moc_cau', 'taste' => 'dam']);
        $non = $this->stocked(['tea_type' => 'non_tom', 'taste' => 'diu']);
        $u = User::factory()->create();
        $this->completedPurchase($u, $moc);
        $this->completedPurchase($u, $moc, 'cancelled');
        $this->completedPurchase($u, $moc, 'completed', now()->subDays(100));
        foreach (range(1, 2) as $i) {
            DB::table('product_views')->insert(['user_id' => $u->id, 'product_id' => $non->product_id, 'viewed_at' => now()->subHours($i * 2)]);
        }
        DB::table('product_views')->insert(['user_id' => $u->id, 'product_id' => $non->product_id, 'viewed_at' => now()->subDays(91)]);

        $profile = TasteProfile::for($u);
        $this->assertEquals(['moc_cau' => 3.0, 'non_tom' => 2.0], $profile['tea_types']);
        $this->assertSame('dam', $profile['taste']);
        $this->assertSame(['tea_types' => [], 'taste' => null], TasteProfile::for(User::factory()->create()));
    }

    public function test_for_you_sort_puts_preferred_type_first(): void
    {
        $popular = $this->stocked(['tea_type' => 'moc_cau']);
        $popular->product->forceFill(['sold_count' => 500])->save();
        $liked = $this->stocked(['tea_type' => 'dinh']);
        $u = User::factory()->create();
        $this->completedPurchase($u, $liked);

        $this->withHeader('Referer', 'http://localhost')->actingAs($u);
        $slugs = collect($this->getJson('/api/v1/products?sort=for_you')->assertOk()->json('data'))->pluck('slug')->all();
        $this->assertSame([$liked->product->slug, $popular->product->slug], $slugs);
    }

    public function test_guest_for_you_equals_popular(): void
    {
        foreach ([5, 50, 20] as $sold) {
            $this->stocked(['tea_type' => 'moc_cau'])->product->forceFill(['sold_count' => $sold])->save();
        }
        $forYou = $this->getJson('/api/v1/products?sort=for_you')->assertOk()->json('data');
        $popular = $this->getJson('/api/v1/products?sort=popular')->assertOk()->json('data');
        $this->assertSame(collect($popular)->pluck('slug')->all(), collect($forYou)->pluck('slug')->all());
    }

    public function test_personal_bonus_never_overrides_budget_or_stock(): void
    {
        $liked = $this->stocked(['tea_type' => 'dinh'], 300000);
        $likedEmpty = $this->stocked(['tea_type' => 'dinh'], 90000, 0);
        $other = $this->stocked(['tea_type' => 'moc_cau'], 90000);
        $u = User::factory()->create();
        $this->completedPurchase($u, $liked);
        $this->completedPurchase($u, $likedEmpty);

        $ids = collect((new ProductMatcher)->match(new Criteria(maxBudget: 100000), $u))->map(fn ($m) => $m->variant->id)->all();
        $this->assertSame([$other->id], $ids);

        // Cùng điều kiện, loại chè ưa thích được xếp trên.
        $liked2 = $this->stocked(['tea_type' => 'dinh'], 95000);
        $matches = (new ProductMatcher)->match(new Criteria(maxBudget: 100000), $u);
        $this->assertSame($liked2->id, $matches[0]->variant->id);
        $this->assertContains('Hợp với loại chè bạn hay chọn', $matches[0]->reasons);
    }
}
