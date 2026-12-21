<?php

namespace App\Domain\Order;

use App\Domain\Inventory\InventoryService;
use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Enums\PaymentMethod;
use App\Domain\Order\Enums\PaymentStatus;
use App\Domain\Payment\Payment;
use App\Domain\Payment\Refund;
use App\Domain\Payment\TransactionStatus;
use App\Domain\Returns\DeliveryFailure;
use App\Domain\Returns\ReturnRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Xử lý đơn của quản trị viên (BPM-11, BPM-18): xác nhận → chuẩn bị → giao → hoàn thành / giao thất bại → giao lại / hoàn về kho. */
class OrderFulfillment
{
    public function __construct(private OrderWorkflow $workflow, private InventoryService $inventory) {}

    public function confirm(Order $o, User $admin): Order
    {
        return $this->locked($o, function (Order $order) use ($admin) {
            if ($order->hasPendingCancellation()) {
                throw new OrderActionRefused('Đơn có yêu cầu hủy đang chờ. Hãy xử lý yêu cầu hủy trước.', 'cancel_request_pending'); // CAN-03
            }
            if ($order->status === OrderStatus::PendingConfirmation && $order->payment_method->isOnline() && $order->payment_status !== PaymentStatus::Paid) {
                throw new OrderActionRefused('Đơn thanh toán trực tuyến chưa nhận được tiền.', 'payment_required');
            }

            return $this->workflow->transition($order, OrderStatus::Confirmed, $admin, 'Cửa hàng xác nhận đơn');
        });
    }

    public function process(Order $o, User $admin): Order
    {
        return $this->locked($o, function (Order $order) use ($admin) {
            if ($order->hasPendingCancellation()) {
                throw new OrderActionRefused('Đơn có yêu cầu hủy đang chờ. Hãy xử lý yêu cầu hủy trước.', 'cancel_request_pending');
            }

            return $this->workflow->transition($order, OrderStatus::Processing, $admin, 'Bắt đầu chuẩn bị hàng');
        });
    }

    /** Bàn giao vận chuyển: xuất kho đúng một lần (INV-13). */
    public function ship(Order $o, User $admin, ?string $trackingCode): Order
    {
        return $this->locked($o, function (Order $order) use ($admin, $trackingCode) {
            $this->workflow->transition($order, OrderStatus::Shipping, $admin, 'Bàn giao vận chuyển'.($trackingCode ? ", mã vận đơn {$trackingCode}" : ''));
            $order->update(['tracking_code' => $trackingCode ?: $order->tracking_code]);
            $this->inventory->commit($order);

            return $order;
        });
    }

    /** Giao thành công (admin bấm, hoặc webhook hãng vận chuyển với $admin = null); COD: người giao đã thu tiền nên ghi nhận giao dịch COD thành công. */
    public function deliver(Order $o, ?User $admin): Order
    {
        return $this->locked($o, function (Order $order) use ($admin) {
            $this->workflow->transition($order, OrderStatus::Completed, $admin, 'Giao hàng thành công');
            if ($order->payment_method === PaymentMethod::Cod && $order->payment_status !== PaymentStatus::Paid) {
                Payment::query()->create([
                    'order_id' => $order->id, 'method' => PaymentMethod::Cod, 'request_id' => $order->order_code.'-COD',
                    'transaction_code' => 'COD-'.$order->order_code, 'expected_amount' => $order->total_amount, 'received_amount' => $order->total_amount,
                    'status' => TransactionStatus::Succeeded, 'paid_at' => now(), 'verified_at' => now(), 'verified_by' => $admin?->id,
                ]);
                $order->update(['payment_status' => PaymentStatus::Paid]);
            }

            return $order;
        });
    }

    public function deliveryFailed(Order $o, ?User $admin, string $reason): Order
    {
        return $this->locked($o, function (Order $order) use ($admin, $reason) {
            $this->workflow->transition($order, OrderStatus::DeliveryFailed, $admin, 'Giao không thành công: '.$reason);
            DeliveryFailure::query()->create(['order_id' => $order->id, 'reason' => $reason, 'actor_id' => $admin?->id]);

            return $order;
        });
    }

    /** Giao lại: không xuất kho lần hai (RET-04, INV-13). */
    public function redeliver(Order $o, ?User $admin): Order
    {
        return $this->locked($o, function (Order $order) use ($admin) {
            $this->workflow->transition($order, OrderStatus::Shipping, $admin, 'Giao lại');
            $this->decide($order, 'redeliver');

            return $order;
        });
    }

    public function returnToStock(Order $o, ?User $admin): Order
    {
        return $this->locked($o, function (Order $order) use ($admin) {
            $this->workflow->transition($order, OrderStatus::Returning, $admin, 'Hoàn hàng về kho');
            if ($order->deliveryFailures()->exists()) {
                $this->decide($order, 'return');
            }

            return $order;
        });
    }

    /**
     * Nhận hàng hoàn: chỉ nhập lại phần còn bán được (RET-05..RET-08); đơn đã trả tiền phát sinh hoàn tiền (RET-09).
     *
     * @param  list<array{variant_id:int, sellable_qty:int, damaged_qty:int}>  $lines
     */
    public function receiveReturn(Order $o, User $admin, array $lines, string $note, ?int $refundAmount = null): Order
    {
        return $this->locked($o, function (Order $order) use ($admin, $lines, $note, $refundAmount) {
            if ($order->status !== OrderStatus::Returning) {
                throw new InvalidOrderTransition($order->status, OrderStatus::Returned);
            }
            if (ReturnRequest::query()->where('order_id', $order->id)->where('status', 'approved')->exists()) {
                // Khách trả toàn bộ: nhận hàng ở trang Trả hàng để không nhập kho và hoàn tiền hai lần.
                throw new OrderActionRefused('Đơn đang có yêu cầu trả hàng đã duyệt. Hãy nhận hàng ở trang Trả hàng.', 'use_return_request');
            }
            $ordered = $order->stockLines();
            $restock = [];
            $damaged = 0;
            foreach ($lines as $l) {
                $vid = (int) $l['variant_id'];
                $total = (int) $l['sellable_qty'] + (int) $l['damaged_qty'];
                if (! isset($ordered[$vid]) || $total > $ordered[$vid]) {
                    throw ValidationException::withMessages(['lines' => 'Số lượng nhận lại vượt số lượng trong đơn.']);
                }
                if ((int) $l['sellable_qty'] > 0) {
                    $restock[$vid] = (int) $l['sellable_qty'];
                }
                $damaged += (int) $l['damaged_qty'];
            }

            $this->workflow->transition($order, OrderStatus::Returned, $admin, trim("Đã nhận hàng hoàn, hỏng {$damaged}. {$note}"));
            if ($restock) {
                $this->inventory->restock($order, $restock, 'Nhập lại hàng hoàn: '.$note);
            }
            if ($order->payment_status === PaymentStatus::Paid) {
                Refund::query()->create(['order_id' => $order->id, 'payment_id' => $order->payments()->where('status', 'succeeded')->value('id'),
                    'amount' => $refundAmount ?? $order->total_amount, 'status' => 'pending', 'reason' => 'Hoàn tiền đơn hoàn hàng']);
                $order->update(['payment_status' => PaymentStatus::RefundPending]);
            }

            return $order;
        });
    }

    private function decide(Order $order, string $decision): void
    {
        $order->deliveryFailures()->whereNull('decision')->reorder('id', 'desc')->limit(1)->update(['decision' => $decision]);
    }

    /** @param callable(Order):Order $fn */
    private function locked(Order $o, callable $fn): Order
    {
        return DB::transaction(function () use ($o, $fn) {
            /** @var Order $order */
            $order = Order::query()->lockForUpdate()->findOrFail($o->id);

            return $fn($order)->refresh();
        });
    }
}
