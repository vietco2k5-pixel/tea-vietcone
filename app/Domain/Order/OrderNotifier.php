<?php

namespace App\Domain\Order;

use App\Domain\Order\Enums\OrderStatus;
use App\Notifications\OrderPlacedVi;
use App\Notifications\OrderStatusChangedVi;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

/** Gửi email đơn hàng sau khi transaction commit; lỗi gửi chỉ ghi log, không làm hỏng giao dịch. */
class OrderNotifier
{
    public function placed(Order $o): void
    {
        $this->later($o, fn () => new OrderPlacedVi($o));
    }

    public function statusChanged(Order $o, OrderStatus $to, ?string $note): void
    {
        if (in_array($to, OrderStatusChangedVi::NOTIFY, true)) {
            $this->later($o, fn () => new OrderStatusChangedVi($o, $to, $note));
        }
    }

    private function later(Order $o, callable $make): void
    {
        DB::afterCommit(function () use ($o, $make) {
            try {
                Notification::send($o->user()->first(), $make());
            } catch (Throwable $e) {
                Log::warning('Gửi email đơn hàng thất bại', ['order' => $o->order_code, 'error' => $e->getMessage()]);
            }
        });
    }
}
