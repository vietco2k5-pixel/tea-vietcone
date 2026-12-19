<?php

namespace App\Domain\Order;

use App\Domain\Order\Enums\OrderStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Điểm duy nhất đổi trạng thái đơn: kiểm tra bảng chuyển hợp lệ, khóa đơn, ghi lịch sử. */
class OrderWorkflow
{
    public function __construct(private OrderNotifier $notifier) {}

    public function transition(Order $o, OrderStatus $to, ?User $actor, ?string $note = null): Order
    {
        return DB::transaction(function () use ($o, $to, $actor, $note) {
            /** @var Order $locked */
            $locked = Order::query()->lockForUpdate()->findOrFail($o->getKey());
            $from = $locked->status;
            if (! $from->canMoveTo($to)) {
                throw new InvalidOrderTransition($from, $to);
            }

            $locked->status = $to;
            match ($to) {
                OrderStatus::Confirmed => $locked->confirmed_at ??= now(),
                OrderStatus::Completed => [$locked->delivery_completed_at ??= now(), $locked->completed_at = now()],
                OrderStatus::Cancelled => [$locked->cancelled_at = now(), $locked->cancel_reason ??= $note],
                default => null,
            };
            $locked->save();
            $this->record($locked, $from, $to, $actor, $note);
            $this->notifier->statusChanged($locked, $to, $note);

            $o->setRawAttributes($locked->getAttributes(), true);

            return $o;
        });
    }

    public function record(Order $o, ?OrderStatus $from, OrderStatus $to, ?User $actor, ?string $note = null): void
    {
        OrderStatusHistory::query()->create([
            'order_id' => $o->id, 'from_status' => $from?->value, 'to_status' => $to->value,
            'actor_id' => $actor?->id, 'note' => $note,
        ]);
    }
}
