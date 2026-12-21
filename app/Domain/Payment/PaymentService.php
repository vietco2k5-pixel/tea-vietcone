<?php

namespace App\Domain\Payment;

use App\Domain\Inventory\InventoryService;
use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Enums\PaymentMethod;
use App\Domain\Order\Enums\PaymentStatus;
use App\Domain\Order\Order;
use App\Domain\Order\OrderActionRefused;
use App\Domain\Order\OrderWorkflow;
use App\Domain\Payment\Gateways\SepayGateway;
use App\Domain\Shipping\ShippingZone;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** Lõi thanh toán (BPM-08, BPM-09, BPM-16, BPM-21): ghi nhận kết quả, khởi tạo giao dịch, đổi phương thức. */
class PaymentService
{
    public function __construct(private OrderWorkflow $workflow, private SepayGateway $sepay, private InventoryService $inventory) {}

    /** Ghi nhận tiền về. Gọi từ webhook đã xác thực hoặc từ quản trị viên xác nhận thủ công (PAY-09). */
    public function recordSuccess(Payment $p, int $amount, string $transactionCode, array $raw, ?User $verifiedBy = null): string
    {
        return DB::transaction(function () use ($p, $amount, $transactionCode, $raw, $verifiedBy) {
            /** @var Order $order */
            $order = Order::query()->lockForUpdate()->findOrFail($p->order_id);
            /** @var Payment $payment */
            $payment = Payment::query()->lockForUpdate()->findOrFail($p->id);
            if ($payment->status === TransactionStatus::Succeeded) {
                return 'duplicate'; // PAY-10: mỗi giao dịch thành công chỉ ghi nhận một lần
            }

            $payment->fill([
                'status' => TransactionStatus::Succeeded, 'received_amount' => $amount, 'transaction_code' => $transactionCode,
                'paid_at' => now(), 'verified_at' => now(), 'verified_by' => $verifiedBy?->id, 'raw' => $raw, 'invalidated_at' => null,
            ])->save();
            $p->setRawAttributes($payment->getAttributes(), true);

            if ($order->status === OrderStatus::Cancelled) {
                // PAY-15: tiền đến sau khi đơn đã hủy → không giao hàng nữa, tự tạo yêu cầu hoàn lại toàn bộ số tiền nhận.
                $req = $order->cancellationRequests()->where('status', 'approved')->latest('id')->first();
                Refund::query()->create(['order_id' => $order->id, 'payment_id' => $payment->id, 'kind' => 'order', 'amount' => $amount,
                    'status' => 'pending', 'source_reference' => $transactionCode, 'reason' => 'Nhận tiền sau khi đơn đã hủy (mã giao dịch '.$transactionCode.')',
                    'bank' => $req?->refund_bank, 'account_no' => $req?->refund_account_no, 'account_name' => $req?->refund_account_name]);
                $order->update(['payment_status' => PaymentStatus::RefundPending]);

                return 'refund_created';
            }
            if ($amount !== $payment->expected_amount) {
                $order->update(['payment_status' => PaymentStatus::PendingVerification]);
                if ($order->status->canMoveTo(OrderStatus::PendingVerification)) {
                    $this->workflow->transition($order, OrderStatus::PendingVerification, $verifiedBy, 'Số tiền nhận khác số tiền đơn');
                }
                $this->reconcile($order, $payment, 'amount_mismatch', $transactionCode); // PAY-16

                return 'reconciliation';
            }

            $order->update(['payment_status' => PaymentStatus::Paid]);
            if (in_array($order->status, [OrderStatus::PendingPayment, OrderStatus::PendingVerification], true)) {
                $this->workflow->transition($order, OrderStatus::PendingConfirmation, $verifiedBy,
                    "Đã nhận thanh toán {$payment->method->label()}, mã giao dịch {$transactionCode}");
            }
            $this->autoConfirmPaid($order, $verifiedBy);
            // Hồ sơ "hết hạn chưa rõ kết quả" đã có câu trả lời: đóng lại để không ai kết luận ngược.
            Reconciliation::query()->where('order_id', $order->id)->where('status', 'pending')->where('reason', 'expired_unverified')
                ->update(['status' => 'resolved', 'result' => 'paid', 'verified_amount' => $amount, 'reference_code' => $transactionCode,
                    'note' => 'Tự đóng: đã nhận thanh toán đủ, mã giao dịch '.$transactionCode, 'processed_at' => now()]);

            return 'paid';
        });
    }

    /**
     * SePay báo có tiền chuyển vào (webhook đã xác thực hoặc API). Gửi lại cùng giao dịch không ghi nhận hai lần (PAY-10).
     * Mã QR là ảnh tĩnh nên khách vẫn có thể quét trả lần nữa: tiền chuyển trùng/thừa cho đơn đã trả tự sinh yêu cầu hoàn tiền,
     * tiền đến sau khi hủy cũng vậy; lệch số tiền đi vào đối soát.
     *
     * @return string paid | duplicate | refund_created | reconciliation
     */
    public function recordBankTransfer(Order $order, int $amount, string $reference, array $raw): string
    {
        $qr = fn () => $order->payments()->where('method', PaymentMethod::VietQr->value);
        if ($qr()->where('transaction_code', $reference)->exists() || Refund::query()->where('source_reference', $reference)->exists()) {
            return 'duplicate'; // SePay gửi lại webhook đã xử lý
        }
        $payment = $qr()->where('status', '!=', TransactionStatus::Succeeded->value)->latest('id')->first();
        if (! $payment && $order->payment_method === PaymentMethod::VietQr && ! $qr()->exists()) {
            // Khách chuyển theo mã đơn trước khi mở trang QR: tạo giao dịch tương ứng rồi ghi nhận như bình thường.
            $payment = Payment::query()->create(['order_id' => $order->id, 'method' => PaymentMethod::VietQr, 'request_id' => $order->order_code,
                'expected_amount' => $order->total_amount, 'status' => TransactionStatus::Pending]);
        }
        if (! $payment) {
            $paid = $qr()->where('status', TransactionStatus::Succeeded->value)->latest('id')->first();
            if ($paid) {
                // Đơn đã được trả rồi: khoản này là tiền thừa của khách, phải trả lại.
                try {
                    Refund::query()->create(['order_id' => $order->id, 'payment_id' => $paid->id, 'kind' => 'duplicate', 'amount' => $amount,
                        'status' => 'pending', 'source_reference' => $reference,
                        'reason' => 'Khách chuyển khoản trùng/thừa '.number_format($amount, 0, ',', '.').' đ (mã giao dịch '.$reference.') cho đơn đã thanh toán']);
                } catch (UniqueConstraintViolationException) {
                    return 'duplicate';
                }
                Log::warning('SePay: chuyển khoản trùng cho đơn đã thanh toán, đã tạo yêu cầu hoàn tiền', ['order' => $order->order_code, 'reference' => $reference]);

                return 'refund_created';
            }
            $this->reconcile($order, null, 'unexpected_transfer', $reference, 'SePay báo nhận '.number_format($amount, 0, ',', '.').' đ');
            Log::warning('SePay: tiền về không khớp giao dịch chờ thanh toán', ['order' => $order->order_code, 'reference' => $reference]);

            return 'reconciliation';
        }
        try {
            return $this->recordSuccess($payment, $amount, $reference, $raw);
        } catch (UniqueConstraintViolationException) {
            Log::warning('SePay: mã tham chiếu đã dùng cho giao dịch khác', ['order' => $order->order_code, 'reference' => $reference]);

            return 'duplicate';
        }
    }

    /**
     * Quản trị viên xác nhận đã thấy tiền chuyển khoản VietQR trong sao kê trước khi hết hạn.
     * Đi qua recordSuccess nên số tiền lệch vẫn chuyển đối soát (PAY-16); trình duyệt khách không bao giờ gọi được (PAY-09).
     */
    public function confirmTransfer(Order $o, int $amount, string $reference, string $note, User $admin): Payment
    {
        // Đơn đã hủy vẫn ghi nhận được tiền chuyển muộn (PAY-15): recordSuccess sẽ tạo đối soát "nhận tiền sau khi hủy".
        $cancelled = $o->status === OrderStatus::Cancelled;
        $payment = Payment::query()->where('order_id', $o->id)->where('method', PaymentMethod::VietQr->value)
            ->where('status', '!=', TransactionStatus::Succeeded->value)
            ->when(! $cancelled, fn ($q) => $q->whereNull('invalidated_at')->where('status', TransactionStatus::Pending->value))
            ->latest('id')->first();
        if (! in_array($o->status, [OrderStatus::PendingPayment, OrderStatus::Cancelled], true) || $o->payment_method !== PaymentMethod::VietQr || ! $payment) {
            throw new OrderActionRefused('Chỉ xác nhận được đơn VietQR đã phát mã và đang chờ thanh toán. Đơn đã hết hạn thì xử lý ở trang Đối soát.', 'transfer_not_confirmable');
        }
        $this->uniqueReference(fn () => $this->recordSuccess($payment, $amount, $reference, ['confirmed_by_admin' => true, 'note' => $note], $admin));

        return $payment->fresh();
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
                $payment = $this->sepay->issue($order);
            } else {
                throw PaymentNotAllowed::notAllowed('Ví MoMo đã ngừng hỗ trợ. Hãy đổi sang chuyển khoản QR hoặc thanh toán khi nhận hàng.');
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
            if (! $to->selectable()) {
                throw PaymentNotAllowed::notAllowed('Phương thức này đã ngừng hỗ trợ.');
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

    /**
     * Quản trị viên kết luận một hồ sơ đối soát dựa trên dữ liệu giao dịch đáng tin cậy (UC-37, PAY-14).
     * paid: ghi nhận đã thu; unpaid: hủy đơn, trả hàng; refund: tạo yêu cầu hoàn tiền.
     */
    public function resolveReconciliation(Reconciliation $r, string $result, ?int $amount, ?string $reference, string $note, User $admin): Reconciliation
    {
        return $this->uniqueReference(fn () => $this->resolveReconciliationNow($r, $result, $amount, $reference, $note, $admin));
    }

    /**
     * Mã giao dịch ngân hàng là duy nhất theo phương thức: mã đã dùng cho giao dịch khác trả 422 thay vì lỗi 500.
     *
     * @template T
     *
     * @param  callable():T  $fn
     * @return T
     */
    private function uniqueReference(callable $fn): mixed
    {
        try {
            return $fn();
        } catch (UniqueConstraintViolationException) {
            throw new OrderActionRefused('Mã tham chiếu đã được dùng cho giao dịch khác.', 'reference_taken');
        }
    }

    private function resolveReconciliationNow(Reconciliation $r, string $result, ?int $amount, ?string $reference, string $note, User $admin): Reconciliation
    {
        return DB::transaction(function () use ($r, $result, $amount, $reference, $note, $admin) {
            /** @var Reconciliation $rec */
            $rec = Reconciliation::query()->lockForUpdate()->findOrFail($r->id);
            if ($rec->status === 'resolved') {
                throw PaymentNotAllowed::notAllowed('Hồ sơ đối soát này đã được xử lý.');
            }
            /** @var Order $order */
            $order = Order::query()->lockForUpdate()->findOrFail($rec->order_id);
            $payment = $rec->payment_id ? Payment::query()->lockForUpdate()->find($rec->payment_id) : null;

            $received = (int) $order->payments()->where('status', TransactionStatus::Succeeded->value)->sum('received_amount');
            if ($result === 'unpaid' && $received > 0) {
                throw PaymentNotAllowed::notAllowed('Đơn đã có tiền về. Hãy chọn đã nhận đủ tiền hoặc hoàn tiền cho khách.');
            }

            match ($result) {
                'paid' => $this->resolvePaid($order, $payment, $amount, $reference, $admin),
                'unpaid' => $this->resolveUnpaid($order, $admin, $note),
                'refund' => $this->resolveRefund($order, $payment, $amount, $note, $admin),
            };

            $rec->fill(['status' => 'resolved', 'result' => $result, 'verified_amount' => $amount, 'reference_code' => $reference ?? $rec->reference_code,
                'note' => $note, 'processed_by' => $admin->id, 'processed_at' => now()])->save();

            return $rec;
        });
    }

    private function resolvePaid(Order $order, ?Payment $payment, ?int $amount, ?string $reference, User $admin): void
    {
        if ($order->status === OrderStatus::Cancelled) {
            throw PaymentNotAllowed::notAllowed('Đơn đã hủy. Hãy chọn kết luận hoàn tiền cho khách.');
        }
        $payment ??= $order->payments()->where('method', $order->payment_method->value)->latest('id')->first()
            ?? Payment::query()->create(['order_id' => $order->id, 'method' => $order->payment_method, 'request_id' => $order->order_code.'-DS'.now()->format('His'),
                'expected_amount' => $order->total_amount, 'status' => TransactionStatus::Pending]);
        if ($payment->status !== TransactionStatus::Succeeded) {
            $payment->fill(['status' => TransactionStatus::Succeeded, 'received_amount' => $amount ?? $payment->expected_amount,
                'transaction_code' => $reference ?? $payment->transaction_code, 'paid_at' => now(), 'invalidated_at' => null])->save();
        }
        $payment->fill(['verified_at' => now(), 'verified_by' => $admin->id])->save();
        $order->update(['payment_status' => PaymentStatus::Paid]);
        if (in_array($order->status, [OrderStatus::PendingPayment, OrderStatus::PendingVerification], true)) {
            $this->workflow->transition($order, OrderStatus::PendingConfirmation, $admin, 'Đối soát: xác nhận đã nhận thanh toán');
        }
        $this->autoConfirmPaid($order, $admin);
    }

    /**
     * Đơn trả trước đã nhận đủ tiền thì không cần admin duyệt lại: tự chuyển "Đã xác nhận" để vào hàng chuẩn bị hàng.
     * Giữ ở "Chờ xác nhận" khi khách đang xin hủy (CAN-03) hoặc khi tắt AUTO_CONFIRM_PAID.
     */
    private function autoConfirmPaid(Order $order, ?User $actor): void
    {
        if (! config('shop.auto_confirm_paid', true) || $order->status !== OrderStatus::PendingConfirmation
            || $order->payment_status !== PaymentStatus::Paid || $order->hasPendingCancellation()) {
            return;
        }
        $this->workflow->transition($order, OrderStatus::Confirmed, $actor, 'Tự xác nhận: đã nhận đủ tiền thanh toán');
    }

    private function resolveUnpaid(Order $order, User $admin, string $note): void
    {
        $order->payments()->whereNull('invalidated_at')->where('status', '!=', TransactionStatus::Succeeded->value)
            ->update(['status' => TransactionStatus::Expired->value, 'invalidated_at' => now()]);
        $order->update(['payment_status' => PaymentStatus::Unpaid]);
        if ($order->status->canMoveTo(OrderStatus::Cancelled)) {
            $this->workflow->transition($order, OrderStatus::Cancelled, $admin, 'Đối soát: xác định chưa thanh toán. '.$note);
            $this->inventory->release($order);
        }
    }

    private function resolveRefund(Order $order, ?Payment $payment, ?int $amount, string $note, User $admin): void
    {
        if ($order->status !== OrderStatus::Cancelled && $order->status->canMoveTo(OrderStatus::Cancelled)) {
            // Hoàn tiền cho đơn còn mở nghĩa là không giao đơn này: hủy và trả hàng giữ về kho.
            $this->workflow->transition($order, OrderStatus::Cancelled, $admin, 'Đối soát: hủy đơn và hoàn tiền. '.$note);
            $this->inventory->release($order);
            $this->alivePayments($order)->update(['status' => TransactionStatus::Cancelled->value, 'invalidated_at' => now()]);
        }
        $refundable = Refund::refundableFor($order);
        $value = min($amount ?? $payment?->received_amount ?? $refundable, $refundable ?: PHP_INT_MAX);
        Refund::query()->create(['order_id' => $order->id, 'payment_id' => $payment?->id, 'amount' => $value, 'status' => 'pending', 'reason' => $note]);
        $order->update(['payment_status' => PaymentStatus::RefundPending]);
    }

    private function alivePayments(Order $order)
    {
        return $order->payments()->whereNull('invalidated_at')->where('status', '!=', TransactionStatus::Succeeded->value);
    }

    protected function assertNoPendingCancellation(Order $order): void
    {
        if ($order->hasPendingCancellation()) { // EF-26-06
            throw new PaymentNotAllowed('Đơn đang có yêu cầu hủy chờ xử lý.', 'cancel_request_pending');
        }
    }
}
