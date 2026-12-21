<?php

namespace App\Domain\Payment;

use App\Domain\Order\Enums\PaymentStatus;
use App\Domain\Order\Order;
use App\Domain\Order\OrderActionRefused;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Hoàn tiền: quản trị viên chuyển khoản trả khách rồi ghi nhận kết quả (hoặc SePay báo tiền ra và web tự ghi nhận). */
class RefundService
{
    public function complete(Refund $r, ?User $admin, string $reference, string $note): Refund
    {
        return $this->finish($r, $admin, 'completed', $note, $reference);
    }

    public function fail(Refund $r, User $admin, string $note): Refund
    {
        return $this->finish($r, $admin, 'failed', $note);
    }

    private function finish(Refund $r, ?User $admin, string $status, string $note, ?string $reference = null): Refund
    {
        return DB::transaction(function () use ($r, $admin, $status, $note, $reference) {
            /** @var Refund $refund */
            $refund = Refund::query()->lockForUpdate()->findOrFail($r->id);
            if (! in_array($refund->status, ['pending', 'processing'], true)) {
                throw new OrderActionRefused('Yêu cầu hoàn tiền này đã được xử lý.', 'already_processed');
            }
            $refund->fill(['status' => $status, 'processed_by' => $admin?->id, 'processed_at' => now(),
                'note' => trim(($reference ? "Mã tham chiếu {$reference}. " : '').$note)])->save();

            if ($refund->kind === 'duplicate') {
                return $refund; // trả lại tiền chuyển trùng: đơn vẫn giữ nguyên trạng thái thanh toán
            }
            /** @var Order $order */
            $order = Order::query()->lockForUpdate()->findOrFail($refund->order_id);
            $refunded = (int) $order->refunds()->where('kind', 'order')->where('status', 'completed')->sum('amount');
            $paid = (int) $order->payments()->where('status', TransactionStatus::Succeeded->value)->sum('received_amount') ?: $order->total_amount;
            $open = $order->refunds()->where('kind', 'order')->whereIn('status', ['pending', 'processing'])->exists();
            $order->update(['payment_status' => match (true) {
                $refunded >= $paid => PaymentStatus::Refunded,
                $refunded > 0 => PaymentStatus::PartiallyRefunded,
                $open => PaymentStatus::RefundPending,
                default => PaymentStatus::Paid,
            }]);

            return $refund;
        });
    }
}
