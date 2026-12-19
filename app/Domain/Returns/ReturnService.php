<?php

namespace App\Domain\Returns;

use App\Domain\Inventory\InventoryService;
use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Enums\PaymentStatus;
use App\Domain\Order\Order;
use App\Domain\Order\OrderActionRefused;
use App\Domain\Order\OrderWorkflow;
use App\Domain\Payment\Refund;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Trả hàng (UC-10, BPM-22): trong 72 giờ từ lúc nhận với mọi lý do; quá hạn chỉ lỗi của cửa hàng. */
class ReturnService
{
    public const WINDOW_HOURS = 72;

    public function __construct(private OrderWorkflow $workflow, private InventoryService $inventory) {}

    /** @param list<array{variant_id:int, quantity:int}> $items */
    public function request(Order $o, User $user, string $reason, array $items, ?string $note): ReturnRequest
    {
        return DB::transaction(function () use ($o, $user, $reason, $items, $note) {
            /** @var Order $order */
            $order = Order::query()->lockForUpdate()->findOrFail($o->id);
            if ($order->status !== OrderStatus::Completed) {
                throw new OrderActionRefused('Chỉ đơn đã giao thành công mới được yêu cầu trả hàng.', 'return_not_allowed');
            }
            if (ReturnRequest::query()->where('order_id', $order->id)->whereIn('status', ['pending', 'approved'])->exists()) {
                throw new OrderActionRefused('Đơn đã có một yêu cầu trả hàng đang xử lý.', 'return_request_open');
            }
            $received = $order->delivery_completed_at ?? $order->completed_at;
            if ($received && $received->lt(now()->subHours(self::WINDOW_HOURS)) && ! in_array($reason, ReturnRequest::STORE_FAULT, true)) {
                throw new OrderActionRefused('Đã quá 3 ngày kể từ khi nhận hàng. Vui lòng liên hệ cửa hàng.', 'return_window_passed');
            }
            // Chỉ trả phần chưa trả ở các lần trước.
            $returned = $this->returnedQty($order);
            $remaining = [];
            foreach ($order->stockLines() as $vid => $q) {
                $remaining[$vid] = $q - ($returned[$vid] ?? 0);
            }
            $this->assertWithinOrder($order, $items, 'items', $remaining);

            return ReturnRequest::query()->create(['order_id' => $order->id, 'user_id' => $user->id, 'reason' => $reason,
                'items' => array_values($items), 'note' => $note, 'status' => 'pending']);
        });
    }

    public function approve(ReturnRequest $r, User $admin): ReturnRequest
    {
        return DB::transaction(function () use ($r, $admin) {
            $req = $this->lock($r, 'pending');
            $order = Order::query()->lockForUpdate()->findOrFail($req->order_id);
            if ($this->isFull($order, $req->items)) {
                $this->workflow->transition($order, OrderStatus::Returning, $admin, 'Duyệt trả toàn bộ đơn: '.$req->reasonLabel());
            }
            $req->fill(['status' => 'approved', 'processed_by' => $admin->id])->save();

            return $req;
        });
    }

    public function reject(ReturnRequest $r, User $admin, string $note): ReturnRequest
    {
        return DB::transaction(function () use ($r, $admin, $note) {
            $req = $this->lock($r, 'pending');
            $req->fill(['status' => 'rejected', 'admin_note' => $note, 'processed_by' => $admin->id])->save();

            return $req;
        });
    }

    /** @param list<array{variant_id:int, sellable_qty:int, damaged_qty:int}> $lines */
    public function receive(ReturnRequest $r, User $admin, array $lines, ?string $note): ReturnRequest
    {
        return DB::transaction(function () use ($r, $admin, $lines, $note) {
            $req = $this->lock($r, 'approved');
            /** @var Order $order */
            $order = Order::query()->lockForUpdate()->findOrFail($req->order_id);
            $requested = array_column($req->items, 'quantity', 'variant_id');
            $counted = array_map(fn ($l) => ['variant_id' => (int) $l['variant_id'], 'quantity' => (int) $l['sellable_qty'] + (int) $l['damaged_qty']], $lines);
            $this->assertWithinOrder($order, $counted, 'lines', $requested);

            $restock = [];
            $amount = 0;
            $prices = $order->items->keyBy('variant_id');
            foreach ($lines as $l) {
                if ((int) $l['sellable_qty'] > 0) {
                    $restock[(int) $l['variant_id']] = (int) $l['sellable_qty'];
                }
                $amount += $prices[(int) $l['variant_id']]->unit_price * ((int) $l['sellable_qty'] + (int) $l['damaged_qty']);
            }
            if ($restock) {
                $this->inventory->restock($req, $restock, 'Nhập lại hàng khách trả, đơn '.$order->order_code);
            }
            if ($order->status === OrderStatus::Returning) {
                $this->workflow->transition($order, OrderStatus::Returned, $admin, trim('Đã nhận hàng khách trả. '.$note));
            }
            $amount = min($amount, Refund::refundableFor($order));
            if ($amount > 0) {
                Refund::query()->create(['order_id' => $order->id, 'payment_id' => $order->payments()->where('status', 'succeeded')->value('id'),
                    'amount' => $amount, 'status' => 'pending', 'reason' => 'Trả hàng: '.$req->reasonLabel()]);
                $order->update(['payment_status' => PaymentStatus::RefundPending]);
            }
            $req->fill(['status' => 'received', 'admin_note' => $note ?? $req->admin_note, 'processed_by' => $admin->id])->save();

            return $req;
        });
    }

    /**
     * @param  list<array{variant_id:int, quantity:int}>  $items
     * @param  array<int,int>  $limits  variant_id => số tối đa
     */
    private function assertWithinOrder(Order $order, array $items, string $field, array $limits): void
    {
        $bought = $order->stockLines();
        $sum = [];
        foreach ($items as $i) {
            $vid = (int) $i['variant_id'];
            $sum[$vid] = ($sum[$vid] ?? 0) + (int) $i['quantity'];
        }
        foreach ($sum as $vid => $qty) {
            if (! isset($bought[$vid]) || $qty > $bought[$vid] || $qty > (int) ($limits[$vid] ?? 0) || ($qty < 1 && $field === 'items')) {
                throw ValidationException::withMessages([$field => 'Số lượng trả vượt số lượng đã mua hoặc đã yêu cầu.']);
            }
        }
    }

    /** Số lượng đã nhận lại ở các yêu cầu trả hàng trước. @return array<int,int> */
    private function returnedQty(Order $order): array
    {
        $sum = [];
        foreach (ReturnRequest::query()->where('order_id', $order->id)->where('status', 'received')->get() as $r) {
            foreach ($r->items as $i) {
                $sum[(int) $i['variant_id']] = ($sum[(int) $i['variant_id']] ?? 0) + (int) $i['quantity'];
            }
        }

        return $sum;
    }

    /** Lần trả này cộng các lần đã trả trước có phủ hết đơn không. @param list<array{variant_id:int, quantity:int}> $items */
    private function isFull(Order $order, array $items): bool
    {
        $req = array_column($items, 'quantity', 'variant_id');
        $returned = $this->returnedQty($order);
        foreach ($order->stockLines() as $vid => $qty) {
            if ((int) ($req[$vid] ?? 0) + ($returned[$vid] ?? 0) < $qty) {
                return false;
            }
        }

        return true;
    }

    private function lock(ReturnRequest $r, string $expected): ReturnRequest
    {
        /** @var ReturnRequest $req */
        $req = ReturnRequest::query()->lockForUpdate()->findOrFail($r->id);
        if ($req->status !== $expected) {
            throw new OrderActionRefused('Yêu cầu trả hàng không ở trạng thái phù hợp cho thao tác này.', 'already_processed');
        }

        return $req;
    }
}
