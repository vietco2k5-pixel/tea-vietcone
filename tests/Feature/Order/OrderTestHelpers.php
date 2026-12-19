<?php

namespace Tests\Feature\Order;

use App\Domain\Account\Address;
use App\Domain\Catalog\ProductVariant;
use App\Domain\Inventory\InventoryService;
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
}
