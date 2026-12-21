<?php

namespace App\Http\Api\V1\Admin;

use App\Domain\Order\CancellationRequest;
use App\Domain\Order\Order;
use App\Domain\Payment\Reconciliation;
use App\Domain\Payment\Refund;
use App\Domain\Returns\DeliveryFailure;
use App\Domain\Returns\ReturnRequest;
use App\Http\Api\V1\Order\OrderResource;
use Illuminate\Http\Request;

/** @mixin Order */
class AdminOrderResource extends OrderResource
{
    public function toArray(Request $request): array
    {
        return array_merge(parent::toArray($request), [
            'customer' => $this->whenLoaded('user', fn () => ['id' => $this->user->id, 'name' => $this->user->name, 'email' => $this->user->email, 'phone' => $this->user->phone]),
            'cancellation_requests' => $this->whenLoaded('cancellationRequests', fn () => $this->cancellationRequests->map(fn (CancellationRequest $c) => [
                'id' => $c->id, 'reason' => $c->reason, 'status' => $c->status, 'status_label' => $c->statusLabel(), 'admin_note' => $c->admin_note,
                'refund_account' => $c->refundAccountText(), 'created_at' => $c->created_at?->toIso8601String(),
            ])->values()),
            'delivery_failures' => $this->whenLoaded('deliveryFailures', fn () => $this->deliveryFailures->map(fn (DeliveryFailure $f) => [
                'reason' => $f->reason, 'decision' => $f->decision, 'created_at' => $f->created_at,
            ])->values()),
            'refunds' => $this->whenLoaded('refunds', fn () => $this->refunds->map(fn (Refund $r) => [
                'id' => $r->id, 'amount' => $r->amount, 'status' => $r->status, 'reason' => $r->reason, 'note' => $r->note, 'kind_label' => $r->kindLabel(),
            ])->values()),
            'reconciliations' => $this->whenLoaded('reconciliations', fn () => $this->reconciliations->map(fn (Reconciliation $r) => [
                'id' => $r->id, 'reason_label' => $r->reasonLabel(), 'status' => $r->status, 'result' => $r->result,
            ])->values()),
            'actions' => $this->adminActions(),
        ]);
    }

    /** Thao tác quản trị hợp lệ ở trạng thái hiện tại, để giao diện chỉ hiện nút đúng. @return list<string> */
    private function adminActions(): array
    {
        return match ($this->status->value) {
            'pending_payment' => $this->payment_method->value === 'vietqr' && $this->payments->contains(
                fn ($p) => $p->method->value === 'vietqr' && $p->status->value === 'pending' && $p->invalidated_at === null) ? ['confirm-transfer'] : [],
            'cancelled' => $this->payment_method->value === 'vietqr' && $this->payments->contains(fn ($p) => $p->method->value === 'vietqr' && $p->status->value !== 'succeeded') ? ['confirm-transfer'] : [],
            'pending_confirmation' => ['confirm'],
            'confirmed' => ['process'],
            'processing' => ['ship'],
            'shipping' => ['deliver', 'delivery-failed'],
            'delivery_failed' => ['redeliver', 'return-to-stock'],
            'returning' => ReturnRequest::query()->where('order_id', $this->id)->where('status', 'approved')->exists() ? [] : ['receive-return'],
            default => [],
        };
    }
}
