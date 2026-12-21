<?php

namespace App\Http\Api\V1\Order;

use App\Domain\Order\Order;
use App\Domain\Order\OrderItem;
use App\Domain\Order\OrderStatusHistory;
use App\Domain\Payment\Banks;
use App\Domain\Payment\Payment;
use App\Domain\Payment\Refund;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Order */
class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_code' => $this->order_code,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'payment_method' => $this->payment_method->value,
            'payment_method_label' => $this->payment_method->label(),
            'payment_status' => $this->payment_status->value,
            'payment_status_label' => $this->payment_status->label(),
            'subtotal' => $this->subtotal,
            'shipping_fee' => $this->shipping_fee,
            'total_amount' => $this->total_amount,
            'recipient_name' => $this->recipient_name,
            'recipient_phone' => $this->recipient_phone,
            'shipping_address' => $this->shipping_address,
            'note' => $this->note,
            'tracking_code' => $this->tracking_code,
            'shipment' => $this->whenLoaded('shipment', fn () => $this->shipment?->toPublicArray()),
            'cancel_reason' => $this->cancel_reason,
            'payment_expires_at' => $this->payment_expires_at?->toIso8601String(),
            'confirmed_at' => $this->confirmed_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'item_count' => $this->whenLoaded('items', fn () => (int) $this->items->sum('quantity')),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn (OrderItem $i) => [
                'variant_id' => $i->variant_id, 'sku' => $i->sku, 'product_name' => $i->product_name, 'variant_label' => $i->variant_label,
                'unit_price' => $i->unit_price, 'quantity' => $i->quantity, 'line_total' => $i->line_total,
            ])->values()),
            'history' => $this->whenLoaded('histories', fn () => $this->histories->map(fn (OrderStatusHistory $h) => [
                'from_status' => $h->from_status?->value, 'to_status' => $h->to_status->value, 'to_label' => $h->to_status->label(),
                'note' => $h->note, 'created_at' => $h->created_at?->toIso8601String(),
            ])->values()),
            'payments' => $this->whenLoaded('payments', fn () => $this->payments->map(fn (Payment $p) => [
                'id' => $p->id, 'method' => $p->method->value, 'status' => $p->status->value, 'status_label' => $p->status->label(),
                'expected_amount' => $p->expected_amount, 'received_amount' => $p->received_amount,
                'pay_url' => $p->isAlive() ? $p->pay_url : null, 'qr_url' => $p->isAlive() ? $p->qr_payload : null,
                'paid_at' => $p->paid_at?->toIso8601String(), 'created_at' => $p->created_at?->toIso8601String(),
            ])->values()),
            'refunds' => $this->whenLoaded('refunds', fn () => $this->refunds->map(fn (Refund $r) => [
                'id' => $r->id, 'amount' => $r->amount, 'status' => $r->status, 'kind_label' => $r->kindLabel(),
                'status_label' => ['pending' => 'Chờ hoàn', 'processing' => 'Đang hoàn', 'completed' => 'Đã hoàn', 'failed' => 'Chưa hoàn được, cửa hàng sẽ liên hệ'][$r->status] ?? $r->status,
                'account' => $r->account_no ? Banks::name($r->bank).' · ****'.substr($r->account_no, -4) : null,
                'processed_at' => $r->processed_at?->toIso8601String(),
            ])->values()),
            'pending_cancellation' => $this->hasPendingCancellation(),
            'can' => $this->abilities(),
        ];
    }
}
