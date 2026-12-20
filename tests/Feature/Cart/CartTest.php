<?php

namespace Tests\Feature\Cart;

use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductVariant;
use App\Domain\Inventory\InventoryService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** FR-05; INV-02, INV-04 */
#[Group('FR-06')]
class CartTest extends TestCase
{
    use RefreshDatabase;

    private function variant(int $stock = 10, array $attrs = []): ProductVariant
    {
        $v = ProductVariant::factory()->create($attrs);
        if ($stock > 0) {
            app(InventoryService::class)->receive($v, $stock, 'Nhập thử', null);
        }

        return $v->fresh();
    }

    public function test_inv02_adding_to_cart_does_not_reserve_stock(): void
    {
        $v = $this->variant(5);
        $this->actingAs(User::factory()->create())
            ->putJson("/api/v1/cart/items/{$v->id}", ['quantity' => 3])
            ->assertOk()->assertJsonPath('data.lines.0.quantity', 3)->assertJsonPath('data.subtotal', 300000);
        $this->assertSame(0, $v->stock->fresh()->reserved);
    }

    public function test_inv04_quantity_above_available_is_rejected(): void
    {
        $v = $this->variant(2);
        $this->actingAs(User::factory()->create())
            ->putJson("/api/v1/cart/items/{$v->id}", ['quantity' => 3])
            ->assertUnprocessable()->assertJsonValidationErrors(['quantity' => 'Chỉ còn 2 sản phẩm']);
    }

    public function test_hidden_or_inactive_variant_cannot_be_added(): void
    {
        $user = User::factory()->create();
        $inactive = $this->variant(5, ['status' => 'inactive']);
        $this->actingAs($user)->putJson("/api/v1/cart/items/{$inactive->id}", ['quantity' => 1])->assertNotFound();

        $hidden = $this->variant(5, ['product_id' => Product::factory()->create(['status' => 'draft'])->id]);
        $this->actingAs($user)->putJson("/api/v1/cart/items/{$hidden->id}", ['quantity' => 1])->assertNotFound();
    }

    public function test_cart_reports_price_change_and_out_of_stock_lines(): void
    {
        $user = User::factory()->create();
        $a = $this->variant(5);
        $b = $this->variant(5);
        $this->actingAs($user)->putJson("/api/v1/cart/items/{$a->id}", ['quantity' => 1])->assertOk();
        $this->actingAs($user)->putJson("/api/v1/cart/items/{$b->id}", ['quantity' => 2])->assertOk();

        $a->update(['price' => 120000]);
        app(InventoryService::class)->issue($b, 5, 'Hư hỏng', null);

        $res = $this->actingAs($user)->getJson('/api/v1/cart')->assertOk();
        $lines = collect($res->json('data.lines'))->keyBy('variant_id');
        $this->assertSame(120000, $lines[$a->id]['price']);
        $this->assertTrue($lines[$a->id]['purchasable']);
        $this->assertFalse($lines[$b->id]['purchasable']);
        $this->assertSame(120000, $res->json('data.subtotal'));
        $this->assertNotEmpty($res->json('data.warnings'));
    }

    public function test_merge_adds_guest_items_capped_by_stock(): void
    {
        $user = User::factory()->create();
        $a = $this->variant(4);
        $b = $this->variant(10);
        $this->actingAs($user)->putJson("/api/v1/cart/items/{$a->id}", ['quantity' => 3])->assertOk();

        $this->actingAs($user)->postJson('/api/v1/cart/merge', ['items' => [
            ['variant_id' => $a->id, 'quantity' => 3],
            ['variant_id' => $b->id, 'quantity' => 2],
            ['variant_id' => 999999, 'quantity' => 1],
        ]])->assertOk();

        $this->assertDatabaseHas('cart_items', ['user_id' => $user->id, 'variant_id' => $a->id, 'quantity' => 4]);
        $this->assertDatabaseHas('cart_items', ['user_id' => $user->id, 'variant_id' => $b->id, 'quantity' => 2]);
        $this->assertDatabaseCount('cart_items', 2);
    }

    public function test_quantity_zero_or_delete_removes_line(): void
    {
        $user = User::factory()->create();
        $a = $this->variant(4);
        $this->actingAs($user)->putJson("/api/v1/cart/items/{$a->id}", ['quantity' => 2])->assertOk();
        $this->actingAs($user)->putJson("/api/v1/cart/items/{$a->id}", ['quantity' => 0])->assertOk()->assertJsonCount(0, 'data.lines');
        $this->actingAs($user)->putJson("/api/v1/cart/items/{$a->id}", ['quantity' => 2])->assertOk();
        $this->actingAs($user)->deleteJson("/api/v1/cart/items/{$a->id}")->assertOk()->assertJsonCount(0, 'data.lines');
    }

    public function test_guest_preview_prices_local_cart_without_login(): void
    {
        $a = $this->variant(2);
        $this->postJson('/api/v1/cart/preview', ['items' => [
            ['variant_id' => $a->id, 'quantity' => 3],
            ['variant_id' => 999999, 'quantity' => 1],
        ]])->assertOk()->assertJsonCount(1, 'data.lines')
            ->assertJsonPath('data.lines.0.purchasable', false)->assertJsonPath('data.lines.0.available', 2);
    }

    public function test_guest_cannot_use_server_cart(): void
    {
        $this->getJson('/api/v1/cart')->assertUnauthorized();
    }
}
