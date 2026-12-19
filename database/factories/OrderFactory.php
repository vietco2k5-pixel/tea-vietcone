<?php

namespace Database\Factories;

use App\Domain\Order\Order;
use App\Domain\Order\OrderCode;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Order> */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        return [
            'order_code' => OrderCode::generate(),
            'user_id' => User::factory(),
            'status' => 'pending_confirmation',
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
            'subtotal' => 200000,
            'shipping_fee' => 15000,
            'total_amount' => 215000,
            'recipient_name' => 'Nguyễn Văn A',
            'recipient_phone' => '0912345678',
            'shipping_address' => 'Xóm 1, Phường Tân Cương, Thái Nguyên',
            'province_code' => '19',
        ];
    }
}
