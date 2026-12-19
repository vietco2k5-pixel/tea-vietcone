<?php

namespace App\Domain\Payment;

use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Enums\PaymentMethod;
use App\Domain\Order\Enums\PaymentStatus;
use App\Domain\Order\Order;
use App\Domain\Order\OrderWorkflow;
use App\Domain\Payment\Gateways\MomoGateway;
use App\Domain\Payment\Gateways\VietQr;
use App\Domain\Shipping\ShippingZone;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Lõi thanh toán (BPM-08, BPM-09, BPM-16, BPM-21): ghi nhận kết quả, khởi tạo giao dịch, đổi phương thức. */
class PaymentService
{
    public function __construct(private OrderWorkflow $workflow, private VietQr $vietQr, private MomoGateway $momo) {}

    /** Ghi nhận tiền về. Gọi từ IPN đã xác thực chữ ký hoặc từ quản trị viên xác nhận thủ công (PAY-09). */
    public function recordSuccess(Payment $p, int $amount, string $transactionCode, array $raw, ?User $verifiedBy = null): void
    {
        DB::transaction(function () use ($p, $amount, $transactionCode, $raw, $verifiedBy) {
            /** @var Order $order */
            $order = Order::query()->lockForUpdate()->findOrFail($p->order_id);
            /** @var Payment $payment */
            $payment = Payment::query()->lockForUpdate()->findOrFail($p->id);
            if ($payment->status === TransactionStatus::Succeeded) {
                return; // PAY-10: mỗi giao dịch thành công chỉ ghi nhận một lần
            }

            $payment->fill([
                'status' => TransactionStatus::Succeeded, 'received_amount' => $amount, 'transaction_code' => $transactionCode,
                'paid_at' => now(), 'verified_at' => now(), 'verified_by' => $verifiedBy?->id, 'raw' => $raw, 'invalidated_at' => null,
            ])->save();
            $p->setRawAttributes($payment->getAttributes(), true);

            if ($order->status === OrderStatus::Cancelled) {
                $this->reconcile($order, $payment, 'paid_after_cancel', $transactionCode); // PAY-15

                return;
            }
            if ($amount !== $payment->expected_amount) {
                $order->update(['payment_status' => PaymentStatus::PendingVerification]);
                if ($order->status->canMoveTo(OrderStatus::PendingVerification)) {
                    $this->workflow->transition($order, OrderStatus::PendingVerification, $verifiedBy, 'Số tiền nhận khác số tiền đơn');
                }
                $this->reconcile($order, $payment, 'amount_mismatch', $transactionCode); // PAY-16

                return;
            }

            $order->update(['payment_status' => PaymentStatus::Paid]);
            if (in_array($order->status, [OrderStatus::PendingPayment, OrderStatus::PendingVerification], true)) {
                $this->workflow->transition($order, OrderStatus::PendingConfirmation, $verifiedBy,
                    "Đã nhận thanh toán {$payment->method->label()}, mã giao dịch {$transactionCode}");
            }
        });
    }

    /** Giao dịch thất bại/hủy/hết hạn phía cổng: vô hiệu giao dịch, đơn vẫn chờ thanh toán nếu còn hạn. */
    public function recordFailure(Payment $p, string $status, array $raw): void
    {
        DB::transaction(function () use ($p, $status, $raw) {
            $order = Order::query()->lockForUpdate()->findOrFail($p->order_id);
            $payment = Payment::query()->lockForUpdate()->findOrFail($p->id);
            if ($payment->status === TransactionStatus::Succeeded) {
                return;
            }
            $payment->fill(['status' => TransactionStatus::from($status), 'invalidated_at' => $payment->invalidated_at ?? now(), 'raw' => $raw])->save();
            $p->setRawAttributes($payment->getAttributes(), true);

            $alive = Payment::query()->where('order_id', $order->id)->whereNull('invalidated_at')
                ->where('status', '!=', TransactionStatus::Succeeded->value)->exists();
            if ($order->payment_status === PaymentStatus::Pending && ! $alive) {
                $order->update(['payment_status' => PaymentStatus::Unpaid]);
            }
        });
    }

    /** Khởi tạo (hoặc thử lại) giao dịch trực tuyến; không bao giờ gia hạn payment_expires_at (PAY-04). */
    public function startOnline(Order $o, PaymentMethod $m): Payment
    {
        return DB::transaction(function () use ($o, $m) {
            /** @var Order $order */
            $order = Order::query()->lockForUpdate()->findOrFail($o->id);
            if ($order->status === OrderStatus::PendingVerification) {
                throw PaymentNotAllowed::notAllowed('Đơn đang chờ đối soát thanh toán, không thể thanh toán lại.'); // PAY-13
            }
            if ($order->status !== OrderStatus::PendingPayment || $order->payment_status === PaymentStatus::Paid) {
                throw PaymentNotAllowed::notAllowed();
            }
            if ($order->payment_method !== $m) {
                throw PaymentNotAllowed::notAllowed('Phương thức khác với phương thức của đơn. Hãy đổi phương thức trước.');
            }
            if ($order->paymentExpired()) {
                throw PaymentNotAllowed::expired();
            }
            $this->assertNoPendingCancellation($order);

            if ($m === PaymentMethod::VietQr) {
                $payment = $this->vietQr->issue($order);
            } else {
                if ($this->alivePayments($order)->exists()) {
                    throw PaymentNotAllowed::inProgress(); // PAY-06
                }
                $payment = $this->startMomo($order);
            }
            $order->update(['payment_status' => PaymentStatus::Pending]);

            return $payment;
        });
    }

    /** Đổi phương thức theo bảng chuyển của v2.0 (UC-26, PAY-05, PAY-07, PAY-08, PAY-13). */
    public function changeMethod(Order $o, PaymentMethod $to, User $actor): Order
    {
        return DB::transaction(function () use ($o, $to, $actor) {
            /** @var Order $order */
            $order = Order::query()->lockForUpdate()->findOrFail($o->id);
            if (! in_array($order->status, [OrderStatus::PendingPayment, OrderStatus::PendingConfirmation], true)
                || ! in_array($order->payment_status, [PaymentStatus::Unpaid, PaymentStatus::Pending], true)) {
                throw PaymentNotAllowed::notAllowed();
            }
            if ($order->paymentExpired()) {
                throw PaymentNotAllowed::expired();
            }
            if ($order->payment_method === $to) {
                throw PaymentNotAllowed::notAllowed('Đơn đang dùng phương thức này.');
            }
            if ($order->payments()->where('method', PaymentMethod::VietQr)->exists()) {
                throw PaymentNotAllowed::vietQrIssued();
            }
            if ($this->alivePayments($order)->exists()) {
                throw PaymentNotAllowed::inProgress();
            }
            $this->assertNoPendingCancellation($order);
            if ($to === PaymentMethod::Cod && ShippingZone::query()->whereKey($order->shipping_zone_id)->where('cod_enabled', false)->exists()) {
                throw PaymentNotAllowed::notAllowed('Khu vực giao hàng của đơn không hỗ trợ thanh toán khi nhận hàng.');
            }

            $from = $order->payment_method;
            $order->payment_method = $to;
            $order->payment_status = PaymentStatus::Unpaid;
            if ($to->isOnline()) {
                $order->payment_started_at ??= now();
                $order->payment_expires_at ??= now()->addMinutes((int) config('shop.payment_ttl_minutes', 30));
            }
            $order->save();
            PaymentMethodHistory::query()->create(['order_id' => $order->id, 'from_method' => $from->value, 'to_method' => $to->value, 'actor_id' => $actor->id]);

            $note = "Đổi phương thức: {$from->label()} → {$to->label()}";
            if ($to->isOnline() && $order->status === OrderStatus::PendingConfirmation) {
                $this->workflow->transition($order, OrderStatus::PendingPayment, $actor, $note);
            } elseif (! $to->isOnline() && $order->status === OrderStatus::PendingPayment) {
                $this->workflow->transition($order, OrderStatus::PendingConfirmation, $actor, $note);
            }

            return $order->refresh();
        });
    }

    /** Tạo hồ sơ đối soát, không trùng lặp cho cùng đơn + giao dịch + lý do. */
    public function reconcile(Order $order, ?Payment $payment, string $reason, ?string $reference = null, ?string $note = null): Reconciliation
    {
        return Reconciliation::query()->firstOrCreate(
            ['order_id' => $order->id, 'payment_id' => $payment?->id, 'reason' => $reason, 'status' => 'pending'],
            ['reference_code' => $reference, 'note' => $note],
        );
    }

    private function alivePayments(Order $order)
    {
        return $order->payments()->whereNull('invalidated_at')->where('status', '!=', TransactionStatus::Succeeded->value);
    }

    /** Mỗi lần thử lại MoMo là một giao dịch mới {order_code}-{n}; hạn của đơn giữ nguyên (PAY-04). */
    protected function startMomo(Order $order): Payment
    {
        $n = $order->payments()->where('method', PaymentMethod::Momo)->count() + 1;
        $payment = Payment::query()->create([
            'order_id' => $order->id, 'method' => PaymentMethod::Momo, 'request_id' => $order->order_code.'-'.$n,
            'expected_amount' => $order->total_amount, 'status' => TransactionStatus::Initiated,
        ]);
        $payment->setRelation('order', $order);
        $payment->update(['pay_url' => $this->momo->create($payment), 'status' => TransactionStatus::Pending]);

        return $payment;
    }

    protected function assertNoPendingCancellation(Order $order): void
    {
        // Bổ sung ở bước yêu cầu hủy (CAN): có yêu cầu hủy đang chờ thì từ chối (EF-26-06).
    }
}
