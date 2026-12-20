<?php

namespace Tests\Feature\Security;

use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** OWASP A03: đầu vào tìm kiếm và bộ lọc được coi là dữ liệu, không ghép vào câu SQL. */
#[Group('security')]
class SqlInjectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_and_filters_treat_input_as_text(): void
    {
        User::factory()->create();
        foreach (['Chè móc câu thử', 'Chè nõn tôm thử'] as $i => $name) {
            $v = ProductVariant::factory()->for(Product::factory()->create(['name' => $name]))->create(['price' => 100000 + $i]);
            DB::table('stock_levels')->insert(['variant_id' => $v->id, 'on_hand' => 5, 'reserved' => 0, 'low_stock_threshold' => 1, 'updated_at' => now()]);
        }

        $payloads = ["' OR 1=1--", '" OR ""="', "%' UNION SELECT email FROM users--", '1; DROP TABLE users'];
        foreach ($payloads as $p) {
            $res = $this->getJson('/api/v1/products?q='.urlencode($p));
            $this->assertContains($res->status(), [200, 422], $p);
            if ($res->status() === 200) {
                $this->assertCount(0, $res->json('data'), $p);
            }
        }
        foreach (['sort' => 'price;DROP TABLE users', 'category' => "1' OR '1'='1", 'min_price' => '0 OR 1=1', 'page' => "1'"] as $k => $v) {
            $this->assertContains($this->getJson("/api/v1/products?{$k}=".urlencode($v))->status(), [200, 422], $k);
        }
        $this->assertSame(1, DB::table('users')->count());
    }
}
