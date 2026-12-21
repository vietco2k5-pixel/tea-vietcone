<?php

namespace App\Http\Api\V1\Admin;

use App\Domain\Audit\Audit;
use App\Domain\Payment\Banks;
use App\Domain\Payment\Refund;
use App\Domain\Payment\RefundService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Hoàn tiền (BPM-16). */
class RefundAdminController
{
    public function __construct(private RefundService $svc) {}

    public function index(Request $request): JsonResponse
    {
        $q = Refund::query()->with(['order:id,order_code,payment_method,status,total_amount', 'processor:id,name']);
        if ($s = $request->query('status')) {
            $q->where('status', $s);
        }
        $page = $q->orderByRaw("status NOT IN ('pending','processing')")->orderByDesc('id')->paginate(20)->withQueryString();

        return response()->json([
            'data' => collect($page->items())->map(fn (Refund $r) => $this->row($r))->all(),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }

    public function complete(Request $request, Refund $refund): JsonResponse
    {
        $d = $request->validate(['reference_code' => ['required', 'string', 'max:64'], 'note' => ['required', 'string', 'max:1000']],
            attributes: ['reference_code' => 'mã tham chiếu', 'note' => 'ghi chú']);
        $r = $this->svc->complete($refund, $request->user(), $d['reference_code'], $d['note']);
        Audit::record('order.refund_completed', $r, $d);

        return response()->json(['data' => $this->row($r->fresh(['order', 'processor']))]);
    }

    public function fail(Request $request, Refund $refund): JsonResponse
    {
        $d = $request->validate(['note' => ['required', 'string', 'max:1000']], attributes: ['note' => 'ghi chú']);
        $r = $this->svc->fail($refund, $request->user(), $d['note']);
        Audit::record('order.refund_failed', $r, $d);

        return response()->json(['data' => $this->row($r->fresh(['order', 'processor']))]);
    }

    /** @return array<string,mixed> */
    private function row(Refund $r): array
    {
        return [
            'id' => $r->id, 'amount' => $r->amount, 'status' => $r->status, 'reason' => $r->reason, 'note' => $r->note,
            'kind' => $r->kind, 'kind_label' => $r->kindLabel(), 'qr_url' => $r->qrUrl(), 'transfer_content' => 'HOAN '.$r->order?->order_code,
            'account' => $r->account_no ? ['bank' => Banks::name($r->bank), 'account_no' => $r->account_no, 'account_name' => $r->account_name] : null,
            'processed_by' => $r->processor?->name, 'processed_at' => $r->processed_at?->toIso8601String(), 'created_at' => $r->created_at?->toIso8601String(),
            'order' => $r->order ? ['order_code' => $r->order->order_code, 'payment_method' => $r->order->payment_method->value,
                'status_label' => $r->order->status->label(), 'total_amount' => $r->order->total_amount] : null,
        ];
    }
}
