<?php

namespace Tests\Feature\Order;

use App\Domain\Order\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** Mua ngay: đặt thẳng một sản phẩm, không qua giỏ. */
#[Group('FR-06')]
class BuyNowTest extends TestCase
{
    use OrderTestHelpers, RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedShipping();
        $this->user = $this->customerWithAddress();
    }

    private function preview(array $body): TestResponse
    {
        return $this->actingAs($this->user)->postJson('/api/v1/checkout/preview', $body + ['address_id' => $this->user->addresses()->first()->id]);
    }

    private function buy(array $body, string $key = 'mua-1', ?User $as = null): TestResponse
    {
        $u = $as ?? $this->user;

        return $this->actingAs($u)->withHeader('Idempotency-Key', $key)->postJson('/api/v1/orders', $body + [
            'address_id' => $u->addresses()->first()->id, 'payment_method' => 'cod', 'expected_total' => 0,
        ]);
    }

    private function total(int $variantId, int $qty): int
    {
        return $this->preview(['items' => [['variant_id' => $variantId, 'quantity' => $qty]]])->assertOk()->json('data.total');
    }

    public function test_buys_directly_reserves_stock_and_leaves_cart_untouched(): void
    {
        $v = $this->stockedVariant(5);
        $other = $this->stockedVariant(5);
        $this->fillCart($this->user, [$v->id => 1, $other->id => 2]);

        $this->buy(['items' => [['variant_id' => $v->id, 'quantity' => 3]], 'expected_total' => $this->total($v->id, 3)])->assertCreated();

        $order = Order::query()->sole();
        $this->assertSame([[$v->id, 3]], $order->items->map(fn ($i) => [$i->variant_id, $i->quantity])->all());
        $this->assertSame(3, $v->stock->fresh()->reserved);
        $this->assertDatabaseHas('cart_items', ['user_id' => $this->user->id, 'variant_id' => $v->id, 'quantity' => 1]);
        $this->assertDatabaseHas('cart_items', ['user_id' => $this->user->id, 'variant_id' => $other->id, 'quantity' => 2]);
    }

    public function test_quantity_above_stock_is_rejected_in_preview_and_order(): void
    {
        $v = $this->stockedVariant(2);
        $items = ['items' => [['variant_id' => $v->id, 'quantity' => 3]]];
        $this->assertStringContainsString('chỉ còn 2 sản phẩm', $this->preview($items)->assertUnprocessable()->json('errors.quantity.0'));

        $total = $this->total($v->id, 1);
        $this->buy($items + ['expected_total' => $total - $v->price + 3 * $v->price])->assertUnprocessable();
        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(0, $v->stock->fresh()->reserved);
    }

    public function test_last_unit_goes_to_only_one_buyer(): void
    {
        $v = $this->stockedVariant(1);
        $total = $this->total($v->id, 1);
        $rival = $this->customerWithAddress();
        $items = ['items' => [['variant_id' => $v->id, 'quantity' => 1]], 'expected_total' => $total];

        $this->buy($items, 'a')->assertCreated();
        $this->buy($items, 'b', $rival)->assertUnprocessable()->assertJsonValidationErrors('quantity');
        $this->assertSame(1, $v->stock->fresh()->reserved);
    }

    /** @return array<string, array{mixed}> */
    public static function badQuantities(): array
    {
        return ['không' => [0], 'âm' => [-1], 'lẻ' => [1.5], 'chữ' => ['abc'], 'quá lớn' => [100], 'tràn số' => ['99999999999999999999'], 'mảng' => [[1]], 'thiếu' => [null]];
    }

    #[DataProvider('badQuantities')]
    public function test_bad_quantity_is_rejected(mixed $qty): void
    {
        $v = $this->stockedVariant(200);
        $items = ['items' => [['variant_id' => $v->id, 'quantity' => $qty]]];
        $this->preview($items)->assertUnprocessable();
        $this->buy($items)->assertUnprocessable();
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_client_cannot_set_price_or_clear_cart_or_mix_sources(): void
    {
        $v = $this->stockedVariant(5);
        $this->fillCart($this->user, [$v->id => 1]);
        $line = ['variant_id' => $v->id, 'quantity' => 1, 'price' => 1, 'unit_price' => 1];

        $this->buy(['items' => [$line], 'expected_total' => 1])->assertConflict();
        $this->buy(['items' => [$line], 'variant_ids' => [$v->id]])->assertUnprocessable();
        $this->buy(['items' => [$line, $line]])->assertUnprocessable();
        $this->buy(['items' => []])->assertUnprocessable();
        $this->buy([])->assertUnprocessable();
        $this->assertDatabaseCount('orders', 0);

        $this->buy(['items' => [$line], 'expected_total' => $this->total($v->id, 1), 'clear_cart' => true])->assertCreated();
        $this->assertSame($v->price, Order::query()->sole()->items->sole()->unit_price);
        $this->assertDatabaseCount('cart_items', 1);
    }

    public function test_hidden_product_other_address_guest_and_unverified_are_blocked(): void
    {
        $hidden = $this->stockedVariant(5);
        $hidden->product->update(['status' => 'draft']);
        $this->preview(['items' => [['variant_id' => $hidden->id, 'quantity' => 1]]])->assertUnprocessable();
        $this->preview(['items' => [['variant_id' => 999999, 'quantity' => 1]]])->assertUnprocessable();

        $v = $this->stockedVariant(5);
        $items = ['items' => [['variant_id' => $v->id, 'quantity' => 1]]];
        $foreign = $this->customerWithAddress()->addresses()->first()->id;
        $this->preview($items + ['address_id' => $foreign])->assertJsonValidationErrors('address_id');
        $this->buy($items + ['address_id' => $foreign])->assertJsonValidationErrors('address_id');

        $this->user->forceFill(['email_verified_at' => null])->save();
        $this->buy($items)->assertForbidden();

        $this->app['auth']->forgetGuards();
        $this->postJson('/api/v1/orders', $items)->assertUnauthorized();
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_double_click_creates_one_order(): void
    {
        $v = $this->stockedVariant(5);
        $body = ['items' => [['variant_id' => $v->id, 'quantity' => 1]], 'expected_total' => $this->total($v->id, 1)];
        $first = $this->buy($body)->assertCreated()->json('data.order_code');
        $this->assertSame($first, $this->buy($body)->assertOk()->json('data.order_code'));
        $this->assertSame(1, $v->stock->fresh()->reserved);
    }

    public function test_open_order_limit_stops_one_account_from_locking_all_stock(): void
    {
        config(['shop.max_open_orders' => 2]);
        $v = $this->stockedVariant(10);
        $body = ['items' => [['variant_id' => $v->id, 'quantity' => 1]], 'expected_total' => $this->total($v->id, 1)];
        $this->buy($body, 'k1')->assertCreated();
        $this->buy($body, 'k2')->assertCreated();
        $this->buy($body, 'k3')->assertUnprocessable()->assertJsonValidationErrors('order');
        $this->assertSame(2, $v->stock->fresh()->reserved);

        Order::query()->first()->forceFill(['status' => 'confirmed'])->save();
        $this->buy($body, 'k4')->assertCreated();
    }
}
