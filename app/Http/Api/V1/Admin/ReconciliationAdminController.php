<?php

namespace App\Http\Api\V1\Admin;

use App\Domain\Audit\Audit;
use App\Domain\Payment\PaymentService;
use App\Domain\Payment\Reconciliation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Xử lý đơn chờ đối soát (UC-37). */
class ReconciliationAdminController
{
    public function index(Request $request): JsonResponse
    {
        $q = Reconciliation::query()->with(['order:id,order_code,status,payment_method,total_amount,recipient_name', 'payment', 'processor:id,name']);
        if ($s = $request->query('status')) {
            $q->where('status', $s);
        }
        $page = $q->orderByRaw("status = 'resolved'")->orderByDesc('id')->paginate(20)->withQueryString();

        return response()->json([
            'data' => collect($page->items())->map(fn (Reconciliation $r) => $this->row($r))->all(),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }

    public function resolve(Request $request, Reconciliation $reconciliation, PaymentService $payments): JsonResponse
    {
        $d = $request->validate([
            'result' => ['required', Rule::in(['paid', 'unpaid', 'refund'])],
            'verified_amount' => ['nullable', 'integer', 'min:0'],
            'reference_code' => ['nullable', 'string', 'max:64'],
            'note' => ['required', 'string', 'max:1000'],
        ], attributes: ['note' => 'căn cứ đối soát']);

        $r = $payments->resolveReconciliation($reconciliation, $d['result'], $d['verified_amount'] ?? null, $d['reference_code'] ?? null, $d['note'], $request->user());
        Audit::record('reconciliation.resolved', $r, $d);

        return response()->json(['data' => $this->row($r->fresh(['order', 'payment', 'processor']))]);
    }

    /** @return array<string,mixed> */
    private function row(Reconciliation $r): array
    {
        return [
            'id' => $r->id, 'reason' => $r->reason, 'reason_label' => $r->reasonLabel(), 'status' => $r->status, 'result' => $r->result,
            'verified_amount' => $r->verified_amount, 'reference_code' => $r->reference_code, 'note' => $r->note,
            'processed_by' => $r->processor?->name, 'processed_at' => $r->processed_at?->toIso8601String(), 'created_at' => $r->created_at?->toIso8601String(),
            'order' => $r->order ? ['order_code' => $r->order->order_code, 'status' => $r->order->status->value, 'status_label' => $r->order->status->label(),
                'payment_method' => $r->order->payment_method->value, 'total_amount' => $r->order->total_amount, 'recipient_name' => $r->order->recipient_name] : null,
            'payment' => $r->payment ? ['method' => $r->payment->method->value, 'status' => $r->payment->status->value, 'request_id' => $r->payment->request_id,
                'transaction_code' => $r->payment->transaction_code, 'expected_amount' => $r->payment->expected_amount, 'received_amount' => $r->payment->received_amount] : null,
        ];
    }
}
