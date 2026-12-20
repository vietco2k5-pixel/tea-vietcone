<?php

namespace Tests\Feature\Payment;

use App\Domain\Order\Order;
use App\Domain\Payment\Payment;
use App\Models\User;

trait PaymentTestHelpers
{
    protected function configureVietQr(): void
    {
        config(['services.sepay.bank' => 'Vietcombank', 'services.sepay.account_no' => '0123456789', 'services.sepay.account_name' => 'CHE VIET TAN CUONG']);
    }

    protected function onlineOrder(string $method = 'vietqr', array $attrs = []): Order
    {
        return Order::factory()->create(array_merge([
            'status' => 'pending_payment', 'payment_method' => $method, 'payment_status' => 'unpaid',
            'payment_started_at' => now(), 'payment_expires_at' => now()->addMinutes(30),
        ], $attrs));
    }

    protected function payment(Order $o, array $attrs = []): Payment
    {
        return Payment::query()->create(array_merge([
            'order_id' => $o->id, 'method' => $o->payment_method->value, 'request_id' => $o->order_code.'-'.uniqid(),
            'expected_amount' => $o->total_amount, 'status' => 'pending',
        ], $attrs));
    }

    protected function owner(Order $o): User
    {
        return $o->user;
    }
}
