<?php

namespace App\Domain\Order;

use App\Domain\Inventory\InventoryService;
use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Enums\PaymentMethod;
use App\Domain\Order\Enums\PaymentStatus;
use App\Domain\Payment\Gateways\MomoGateway;
use App\Domain\Payment\Gateways\MomoResult;
use App\Domain\Payment\Payment;
use App\Domain\Payment\PaymentService;
use App\Domain\Payment\Refund;
use App\Domain\Payment\TransactionStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Yêu cầu hủy đơn (UC-09, UC-23; CAN-01..CAN-09). */
class CancellationService
{
    public function __construct(
        private OrderWorkflow $workflow,
        private InventoryService $inventory,
        private PaymentService $payments,
        private MomoGateway $momo,
    ) {}

    public function request(Order $o, User $user, string $reason): CancellationRequest
    {
        return DB::transaction(function () use ($o, $user, $reason) {
            /** @var Order $order */
            $order = Order::query()->lockForUpdate()->findOrFail($o->id);
            if (! in_array($order->status, [OrderStatus::PendingPayment, OrderStatus::PendingVerification, OrderStatus::PendingConfirmation], true)) {
                throw new OrderActionRefused('Đơn đã được xác nhận nên không thể gửi yêu cầu hủy. Vui lòng liên hệ cửa hàng.', 'cancel_not_allowed'); // CAN-01
            }
            if ($order->hasPendingCancellation()) {
                throw new OrderActionRefused('Đơn đã có một yêu cầu hủy đang chờ xử lý.', 'cancel_request_pending'); // CAN-02
            }

            return CancellationRequest::query()->create(['order_id' => $order->id, 'user_id' => $user->id, 'reason' => $reason, 'status' => 'pending']);
        });
    }

    public function approve(CancellationRequest $r, User $admin): CancellationRequest
    {
        // Hỏi MoMo trước (ngoài khóa) cho các giao dịch chưa kết thúc; chưa rõ thì phải đối soát trước (CAN-09).
        $order = $r->order;
        foreach ($order->payments()->where('method', PaymentMethod::Momo->value)->whereNull('invalidated_at')
            ->where('status', '!=', TransactionStatus::Succeeded->value)->get() as $p) {
            $res = $this->momo->query($p);
            if ($res->state === 'succeeded' && $res->transId !== null && $res->amount !== null) {
                $this->payments->recordSuccess($p, $res->amount, $res->transId, $res->raw);
            } elseif ($res->state === 'failed') {
                $this->payments->recordFailure($p, MomoResult::failureStatus($res->resultCode), $res->raw);
            } else {
                throw new OrderActionRefused('Chưa xác định được kết quả thanh toán MoMo. Hãy đối soát trước khi chấp nhận hủy.', 'reconcile_first');
            }
        }

        return DB::transaction(function () use ($r, $admin) {
            $req = $this->lockPending($r);
            /** @var Order $order */
            $order = Order::query()->lockForUpdate()->findOrFail($req->order_id);
            if ($order->status === OrderStatus::PendingVerification || $order->payment_status === PaymentStatus::PendingVerification) {
                throw new OrderActionRefused('Đơn đang chờ đối soát thanh toán. Hãy đối soát trước khi chấp nhận hủy.', 'reconcile_first');
            }

            $this->workflow->transition($order, OrderStatus::Cancelled, $admin, 'Chấp nhận yêu cầu hủy: '.$req->reason);
            $this->inventory->release($order); // CAN-07
            Payment::query()->where('order_id', $order->id)->whereNull('invalidated_at')
                ->where('status', '!=', TransactionStatus::Succeeded->value)
                ->update(['status' => TransactionStatus::Cancelled->value, 'invalidated_at' => now()]);

            if ($order->payment_status === PaymentStatus::Paid) { // CAN-08
                $paid = (int) $order->payments()->where('status', TransactionStatus::Succeeded->value)->sum('received_amount');
                Refund::query()->create(['order_id' => $order->id, 'payment_id' => $order->payments()->where('status', 'succeeded')->value('id'),
                    'amount' => $paid ?: $order->total_amount, 'status' => 'pending', 'reason' => 'Hủy đơn đã thanh toán: '.$req->reason]);
                $order->update(['payment_status' => PaymentStatus::RefundPending]);
            }

            $req->fill(['status' => 'approved', 'processed_by' => $admin->id, 'processed_at' => now()])->save();

            return $req;
        });
    }

    public function reject(CancellationRequest $r, User $admin, string $note): CancellationRequest
    {
        return DB::transaction(function () use ($r, $admin, $note) {
            $req = $this->lockPending($r);
            $req->fill(['status' => 'rejected', 'admin_note' => $note, 'processed_by' => $admin->id, 'processed_at' => now()])->save();

            return $req;
        });
    }

    private function lockPending(CancellationRequest $r): CancellationRequest
    {
        /** @var CancellationRequest $req */
        $req = CancellationRequest::query()->lockForUpdate()->findOrFail($r->id);
        if ($req->status !== 'pending') {
            throw new OrderActionRefused('Yêu cầu hủy này đã được xử lý.', 'already_processed');
        }

        return $req;
    }
}
