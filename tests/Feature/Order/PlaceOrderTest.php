<?php

namespace Tests\Feature\Order;

use App\Domain\Order\Order;
use App\Domain\Shipping\ShippingZone;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** FR-06, UC-06; INV-03, SHP-09, PAY-03 */
#[Group('FR-06')]
#[Group('FR-09')]
class PlaceOrderTest extends TestCase
{
    use OrderTestHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedShipping();
        config(['services.sepay.bank' => '970436', 'services.sepay.account_no' => '0123456789', 'services.sepay.account_name' => 'CHE VIET']);
    }

    public function test_inv03_placing_order_reserves_stock_and_clears_only_ordered_lines(): void
    {
        $u = $this->customerWithAddress();
        $a = $this->stockedVariant(5);
        $b = $this->stockedVariant(5);
        $this->fillCart($u, [$a->id => 2, $b->id => 1]);

        $res = $this->placeOrder($u, [$a->id])->assertCreated();
        $res->assertJsonPath('data.status', 'pending_confirmation')->assertJsonPath('data.payment_status', 'unpaid')
            ->assertJsonPath('data.subtotal', 200000)->assertJsonPath('data.shipping_fee', 15000)->assertJsonPath('data.total_amount', 215000)
            ->assertJsonPath('data.items.0.quantity', 2);
        $this->assertMatchesRegularExpression('/^CV\d{6}[A-Z0-9]{4}$/', $res->json('data.order_code'));

        $this->assertSame(2, $a->stock->fresh()->reserved);
        $this->assertSame(0, $b->stock->fresh()->reserved);
        $this->assertDatabaseMissing('cart_items', ['user_id' => $u->id, 'variant_id' => $a->id]);
        $this->assertDatabaseHas('cart_items', ['user_id' => $u->id, 'variant_id' => $b->id]);
        $this->assertDatabaseHas('order_status_histories', ['to_status' => 'pending_confirmation', 'from_status' => null]);
    }

    public function test_shp09_order_keeps_fee_after_zone_fee_changes(): void
    {
        $u = $this->customerWithAddress();
        $a = $this->stockedVariant(5);
        $this->fillCart($u, [$a->id => 1]);
        $code = $this->placeOrder($u, [$a->id])->assertCreated()->json('data.order_code');

        ShippingZone::query()->update(['shipping_fee' => 99000]);
        $this->actingAs($u)->getJson("/api/v1/orders/{$code}")->assertOk()->assertJsonPath('data.shipping_fee', 15000);
    }

    public function test_pay03_online_order_gets_30_minute_deadline_cod_gets_none(): void
    {
        Carbon::setTestNow('2026-12-24 10:00:00');
        $u = $this->customerWithAddress();
        $a = $this->stockedVariant(5);
        $b = $this->stockedVariant(5);
        $this->fillCart($u, [$a->id => 1, $b->id => 1]);

        $this->placeOrder($u, [$a->id], 'vietqr', key: 'k-online')->assertCreated()->assertJsonPath('data.status', 'pending_payment');
        $online = Order::query()->where('payment_method', 'vietqr')->firstOrFail();
        $this->assertSame('2026-12-24 10:30:00', $online->payment_expires_at->format('Y-m-d H:i:s'));

        $this->placeOrder($u, [$b->id], 'cod', key: 'k-cod')->assertCreated();
        $this->assertNull(Order::query()->where('payment_method', 'cod')->firstOrFail()->payment_expires_at);
    }

    public function test_unverified_email_cannot_order(): void
    {
        $u = $this->customerWithAddress();
        $u->forceFill(['email_verified_at' => null])->save();
        $a = $this->stockedVariant(5);
        $this->fillCart($u, [$a->id => 1]);
        $this->actingAs($u)->withHeader('Idempotency-Key', 'x')->postJson('/api/v1/orders', [
            'address_id' => $u->addresses()->first()->id, 'payment_method' => 'cod', 'variant_ids' => [$a->id], 'expected_total' => 115000,
        ])->assertForbidden()->assertJsonPath('code', 'email_unverified');
    }

    public function test_price_change_since_preview_returns_409_without_order(): void
    {
        $u = $this->customerWithAddress();
        $a = $this->stockedVariant(5);
        $this->fillCart($u, [$a->id => 1]);
        $a->update(['price' => 150000]);

        $this->placeOrder($u, [$a->id], 'cod', 115000)->assertStatus(409)
            ->assertJsonPath('code', 'price_changed')->assertJsonPath('total', 165000);
        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(0, $a->stock->fresh()->reserved);
    }

    public function test_cod_not_allowed_in_zone_without_cod(): void
    {
        ShippingZone::query()->update(['cod_enabled' => false]);
        $u = $this->customerWithAddress();
        $a = $this->stockedVariant(5);
        $this->fillCart($u, [$a->id => 1]);
        $this->actingAs($u)->postJson('/api/v1/checkout/preview', ['variant_ids' => [$a->id], 'address_id' => $u->addresses()->first()->id])
            ->assertOk()->assertJsonPath('data.payment_methods', ['vietqr']);
        $this->placeOrder($u, [$a->id], 'cod')->assertUnprocessable()->assertJsonValidationErrors('payment_method');
    }

    public function test_same_idempotency_key_returns_same_order(): void
    {
        $u = $this->customerWithAddress();
        $a = $this->stockedVariant(5);
        $this->fillCart($u, [$a->id => 2]);
        $first = $this->placeOrder($u, [$a->id], 'cod', 215000, 'same')->assertCreated()->json('data.order_code');
        $second = $this->placeOrder($u, [$a->id], 'cod', 215000, 'same')->assertOk()->json('data.order_code');

        $this->assertSame($first, $second);
        $this->assertDatabaseCount('orders', 1);
        $this->assertSame(2, $a->stock->fresh()->reserved);
    }

    public function test_two_orders_cannot_oversell_last_unit(): void
    {
        $a = $this->stockedVariant(1);
        $u1 = $this->customerWithAddress();
        $u2 = $this->customerWithAddress();
        $this->fillCart($u1, [$a->id => 1]);
        $this->fillCart($u2, [$a->id => 1]);

        $this->placeOrder($u1, [$a->id], 'cod', 115000)->assertCreated();
        $this->placeOrder($u2, [$a->id], 'cod', 115000)->assertUnprocessable()->assertJsonValidationErrors('quantity');
        $this->assertSame(1, $a->stock->fresh()->reserved);
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_customer_cannot_see_other_customers_order(): void
    {
        $u = $this->customerWithAddress();
        $a = $this->stockedVariant(5);
        $this->fillCart($u, [$a->id => 1]);
        $code = $this->placeOrder($u, [$a->id])->assertCreated()->json('data.order_code');

        $this->actingAs(User::factory()->create())->getJson("/api/v1/orders/{$code}")->assertNotFound();
        $this->actingAs($u)->getJson('/api/v1/orders')->assertOk()->assertJsonPath('data.0.order_code', $code);
    }

    public function test_vietqr_hidden_when_bank_not_configured(): void
    {
        config(['services.sepay.bank' => null, 'services.sepay.account_no' => null, 'services.sepay.account_name' => null]);
        $u = $this->customerWithAddress();
        $a = $this->stockedVariant(5);
        $this->fillCart($u, [$a->id => 1]);
        $this->actingAs($u)->postJson('/api/v1/checkout/preview', ['variant_ids' => [$a->id], 'address_id' => $u->addresses()->first()->id])
            ->assertOk()->assertJsonPath('data.payment_methods', ['cod']);
        $this->placeOrder($u, [$a->id], 'vietqr', 115000)->assertUnprocessable()->assertJsonValidationErrors('payment_method');
    }

    public function test_momo_is_no_longer_offered(): void
    {
        $u = $this->customerWithAddress();
        $a = $this->stockedVariant(5);
        $this->fillCart($u, [$a->id => 1]);
        $this->actingAs($u)->postJson('/api/v1/checkout/preview', ['variant_ids' => [$a->id], 'address_id' => $u->addresses()->first()->id])
            ->assertOk()->assertJsonPath('data.payment_methods', ['cod', 'vietqr']);
        $this->placeOrder($u, [$a->id], 'momo', 115000)->assertUnprocessable()->assertJsonValidationErrors('payment_method');
    }

    public function test_unsupported_area_cannot_order(): void
    {
        ShippingZone::query()->update(['is_active' => false]);
        $u = $this->customerWithAddress();
        $a = $this->stockedVariant(5);
        $this->fillCart($u, [$a->id => 1]);
        $this->placeOrder($u, [$a->id], 'cod', 115000)->assertUnprocessable()->assertJsonPath('code', 'unsupported_area');
    }
}
