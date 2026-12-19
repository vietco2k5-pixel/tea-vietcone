<?php

namespace App\Http\Api\V1\Admin;

use App\Domain\Audit\Audit;
use App\Domain\Delivery\ShipmentService;
use App\Domain\Order\Order;
use App\Domain\Order\OrderActionRefused;
use App\Domain\Order\OrderFulfillment;
use App\Domain\Payment\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/** Quản lý đơn hàng (FR-16, UC-22..UC-24). */
class OrderAdminController
{
    public function __construct(private OrderFulfillment $flow) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $q = Order::query()->with(['items', 'payments', 'user:id,name,email,phone']);
        foreach (['status', 'payment_status', 'payment_method'] as $f) {
            if ($v = $request->query($f)) {
                $q->where($f, $v);
            }
        }
        if ($s = trim((string) $request->query('q'))) {
            $q->where(fn ($w) => $w->where('order_code', 'like', "%{$s}%")->orWhere('recipient_name', 'like', "%{$s}%")->orWhere('recipient_phone', 'like', "%{$s}%"));
        }

        return AdminOrderResource::collection($q->latest('id')->paginate(20)->withQueryString());
    }

    public function show(string $code): AdminOrderResource
    {
        return $this->resource($this->find($code));
    }

    public function confirm(Request $r, string $code): AdminOrderResource
    {
        return $this->done($r, 'order.confirmed', $this->flow->confirm($this->find($code), $r->user()));
    }

    public function process(Request $r, string $code): AdminOrderResource
    {
        return $this->done($r, 'order.processing', $this->flow->process($this->find($code), $r->user()));
    }

    public function ship(Request $r, string $code): AdminOrderResource
    {
        $d = $r->validate(['tracking_code' => ['nullable', 'string', 'max:50', 'regex:/^[A-Za-z0-9\-_.]+$/']], attributes: ['tracking_code' => 'mã vận đơn']);

        return $this->done($r, 'order.shipped', app(ShipmentService::class)->handover($this->find($code), $r->user(), $d['tracking_code'] ?? null), $d);
    }

    /** Thử trạng thái vận chuyển cho đơn dùng vận chuyển mô phỏng. */
    public function simulateShipment(Request $r, string $code): AdminOrderResource
    {
        $d = $r->validate(['status_code' => ['required', Rule::in(array_keys(config('viettelpost.simulate_codes')))]], attributes: ['status_code' => 'trạng thái']);
        $order = $this->find($code);
        $shipment = $order->shipment;
        if (! $shipment || $shipment->carrier !== 'simulated') {
            throw new OrderActionRefused('Chỉ mô phỏng được đơn dùng vận chuyển mô phỏng.', 'not_simulated');
        }
        $status = (string) $d['status_code'];
        app(ShipmentService::class)->applyEvent($shipment->tracking_code, $status, config("viettelpost.simulate_codes.{$status}"), 'Mô phỏng từ trang quản trị', now());

        return $this->done($r, 'shipment.simulated', $order->fresh(), $d);
    }

    public function deliver(Request $r, string $code): AdminOrderResource
    {
        return $this->done($r, 'order.delivered', $this->flow->deliver($this->find($code), $r->user()));
    }

    public function deliveryFailed(Request $r, string $code): AdminOrderResource
    {
        $d = $r->validate(['reason' => ['required', 'string', 'max:500']], attributes: ['reason' => 'lý do']);

        return $this->done($r, 'order.delivery_failed', $this->flow->deliveryFailed($this->find($code), $r->user(), $d['reason']), $d);
    }

    public function redeliver(Request $r, string $code): AdminOrderResource
    {
        return $this->done($r, 'order.redeliver', $this->flow->redeliver($this->find($code), $r->user()));
    }

    public function returnToStock(Request $r, string $code): AdminOrderResource
    {
        return $this->done($r, 'order.returning', $this->flow->returnToStock($this->find($code), $r->user()));
    }

    public function receiveReturn(Request $r, string $code): AdminOrderResource
    {
        $d = $r->validate([
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.variant_id' => ['required', 'integer'],
            'lines.*.sellable_qty' => ['required', 'integer', 'min:0'],
            'lines.*.damaged_qty' => ['required', 'integer', 'min:0'],
            'note' => ['required', 'string', 'max:500'],
        ], attributes: ['note' => 'ghi chú kiểm hàng']);

        return $this->done($r, 'order.returned', $this->flow->receiveReturn($this->find($code), $r->user(), $d['lines'], $d['note']), $d);
    }

    /** Xác nhận chuyển khoản VietQR khi đã thấy tiền trong sao kê. */
    public function confirmTransfer(Request $r, string $code, PaymentService $payments): AdminOrderResource
    {
        $d = $r->validate([
            'amount' => ['required', 'integer', 'min:1'],
            'reference_code' => ['required', 'string', 'max:64'],
            'note' => ['required', 'string', 'max:1000'],
        ], attributes: ['amount' => 'số tiền nhận', 'reference_code' => 'mã giao dịch ngân hàng', 'note' => 'căn cứ xác nhận']);
        $order = $this->find($code);
        $payments->confirmTransfer($order, (int) $d['amount'], $d['reference_code'], $d['note'], $r->user());

        return $this->done($r, 'order.transfer_confirmed', $order->fresh(), $d);
    }

    private function find(string $code): Order
    {
        return Order::query()->where('order_code', $code)->firstOrFail();
    }

    private function resource(Order $o): AdminOrderResource
    {
        return new AdminOrderResource($o->load(['items', 'histories', 'payments', 'user', 'cancellationRequests', 'deliveryFailures', 'refunds', 'reconciliations', 'shipment.events']));
    }

    /** @param array<string,mixed> $data */
    private function done(Request $r, string $action, Order $o, array $data = []): AdminOrderResource
    {
        Audit::record($action, $o, $data + ['order_code' => $o->order_code]);

        return $this->resource($o);
    }
}
