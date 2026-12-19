<?php

namespace App\Domain\Payment;

use App\Domain\Inventory\InventoryService;
use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Enums\PaymentMethod;
use App\Domain\Order\Enums\PaymentStatus;
use App\Domain\Order\Order;
use App\Domain\Order\OrderWorkflow;
use App\Domain\Payment\Gateways\MomoGateway;
use App\Domain\Payment\Gateways\MomoResult;
use Illuminate\Support\Facades\DB;

/**
 * Xử lý đơn trực tuyến quá hạn (BPM-21). Chạy lặp lại hay chồng nhau đều an toàn:
 * mỗi đơn được khóa và kiểm tra lại trạng thái trước khi đổi.
 */
class ExpireOverduePayments
{
    public function __construct(
        private PaymentService $payments,
        private MomoGateway $momo,
        private OrderWorkflow $workflow,
        private InventoryService $inventory,
    ) {}

    /** @return array{cancelled:int, verification:int, paid:int} */
    public function run(?Order $only = null): array
    {
        $result = ['cancelled' => 0, 'verification' => 0, 'paid' => 0];
        $q = Order::query()->where('status', OrderStatus::PendingPayment->value)->where('payment_expires_at', '<=', now());
        if ($only) {
            $q->whereKey($only->getKey());
        }
        foreach ($q->orderBy('id')->limit(200)->get() as $order) {
            $outcome = $this->expire($order);
            if ($outcome) {
                $result[$outcome]++;
            }
        }

        return $result;
    }

    private function expire(Order $order): ?string
    {
        // Hỏi MoMo trước, ngoài khóa, để không giữ khóa trong lúc chờ mạng.
        $unknown = false;
        foreach ($order->payments()->where('method', PaymentMethod::Momo->value)->whereNull('invalidated_at')
            ->where('status', '!=', TransactionStatus::Succeeded->value)->get() as $p) {
            $r = $this->momo->query($p);
            if ($r->state === 'succeeded' && $r->transId !== null && $r->amount !== null) {
                $this->payments->recordSuccess($p, $r->amount, $r->transId, $r->raw);

                return 'paid';
            }
            if ($r->state === 'failed') {
                $this->payments->recordFailure($p, MomoResult::failureStatus($r->resultCode), $r->raw);
            } else {
                $unknown = true;
            }
        }

        return DB::transaction(function () use ($order, $unknown) {
            /** @var Order $locked */
            $locked = Order::query()->lockForUpdate()->find($order->id);
            if (! $locked || $locked->status !== OrderStatus::PendingPayment || ! $locked->paymentExpired()) {
                return null;
            }
            $vietQrIssued = $locked->payments()->where('method', PaymentMethod::VietQr->value)->exists();

            if ($unknown || $vietQrIssued) {
                // PAY-12: chưa xác minh được thì chờ đối soát, vẫn giữ hàng.
                $locked->update(['payment_status' => PaymentStatus::PendingVerification]);
                $this->workflow->transition($locked, OrderStatus::PendingVerification, null, 'Hết hạn thanh toán, chờ đối soát');
                $payment = $locked->payments()->latest('id')->first();
                $this->payments->reconcile($locked, $payment, 'expired_unverified');

                return 'verification';
            }

            // PAY-11: xác định chưa thanh toán → tự hủy, trả hàng về kho.
            $locked->update(['payment_status' => PaymentStatus::Unpaid]);
            $this->workflow->transition($locked, OrderStatus::Cancelled, null, 'Đơn tự hủy do hết hạn thanh toán');
            $this->inventory->release($locked);
            $this->afterAutoCancel($locked);

            return 'cancelled';
        });
    }

    /** Móc cho bước yêu cầu hủy: đóng yêu cầu hủy đang chờ (CAN-10). */
    protected function afterAutoCancel(Order $order): void
    {
        $order->cancellationRequests()->where('status', 'pending')
            ->update(['status' => 'closed', 'admin_note' => 'Đơn tự hủy do hết hạn thanh toán', 'processed_at' => now()]);
    }
}
