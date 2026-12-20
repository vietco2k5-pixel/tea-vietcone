<?php

namespace Tests\Feature\Order;

use App\Domain\Account\Address;
use App\Domain\Catalog\ProductVariant;
use App\Domain\Inventory\InventoryService;
use App\Domain\Inventory\StockLevel;
use App\Domain\Order\Order;
use App\Domain\Payment\Payment;
use App\Domain\Payment\PaymentService;
use App\Models\User;
use Database\Seeders\ShippingSeeder;
use Illuminate\Testing\TestResponse;

/** Dựng dữ liệu đặt hàng dùng chung cho các test đợt 2. */
trait OrderTestHelpers
{
    protected function seedShipping(): void
    {
        $this->seed(ShippingSeeder::class);
    }

    protected function stockedVariant(int $stock = 10, int $price = 100000): ProductVariant
    {
        $v = ProductVariant::factory()->create(['price' => $price]);
        if ($stock > 0) {
            app(InventoryService::class)->receive($v, $stock, 'Nhập thử', null);
        }

        return $v->fresh();
    }

    protected function customerWithAddress(string $province = '19'): User
    {
        $u = User::factory()->create();
        $a = new Address(['recipient_name' => 'Nguyễn Văn A', 'phone' => '0912345678', 'province_code' => $province,
            'province_name' => 'Thái Nguyên', 'ward' => 'Phường Tân Cương', 'street' => 'Xóm 1', 'is_default' => true]);
        $a->user()->associate($u)->save();

        return $u;
    }

    /** @param array<int,int> $lines variant_id => qty */
    protected function fillCart(User $u, array $lines): void
    {
        foreach ($lines as $id => $qty) {
            $this->actingAs($u)->putJson("/api/v1/cart/items/{$id}", ['quantity' => $qty])->assertOk();
        }
    }

    /** @param array<int,int> $variantIds */
    protected function placeOrder(User $u, array $variantIds, string $method = 'cod', ?int $expectedTotal = null, string $key = 'key-1'): TestResponse
    {
        $address = $u->addresses()->first();
        if ($expectedTotal === null) {
            $expectedTotal = $this->actingAs($u)->postJson('/api/v1/checkout/preview', ['variant_ids' => $variantIds, 'address_id' => $address->id])
                ->assertOk()->json('data.total');
        }

        return $this->actingAs($u)->withHeader('Idempotency-Key', $key)->postJson('/api/v1/orders', [
            'address_id' => $address->id, 'payment_method' => $method, 'variant_ids' => $variantIds, 'expected_total' => $expectedTotal,
        ]);
    }

    /** Đặt một đơn thật qua API (giữ kho), tùy chọn ghi nhận đã thanh toán trực tuyến. */
    protected function placedOrder(string $method = 'cod', int $stock = 5, int $qty = 2, bool $paid = false): Order
    {
        config(['services.sepay.bank' => '970436', 'services.sepay.account_no' => '0123456789', 'services.sepay.account_name' => 'CHE VIET']);
        $u = $this->customerWithAddress();
        $v = $this->stockedVariant($stock);
        $this->fillCart($u, [$v->id => $qty]);
        $code = $this->placeOrder($u, [$v->id], $method, key: uniqid('k', true))->assertCreated()->json('data.order_code');
        $order = Order::query()->where('order_code', $code)->firstOrFail();
        if ($paid) {
            $p = Payment::query()->create(['order_id' => $order->id, 'method' => $method, 'request_id' => $code.'-1',
                'expected_amount' => $order->total_amount, 'status' => 'pending']);
            app(PaymentService::class)->recordSuccess($p, $order->total_amount, 'TX'.$order->id, []);
        }

        return $order->fresh();
    }

    /** @return array{on_hand:int, reserved:int} */
    protected function stockOf(Order $o): array
    {
        $s = StockLevel::query()->where('variant_id', $o->items()->first()->variant_id)->firstOrFail();

        return ['on_hand' => $s->on_hand, 'reserved' => $s->reserved];
    }
}
