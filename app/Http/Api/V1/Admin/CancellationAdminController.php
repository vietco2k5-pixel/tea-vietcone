<?php

namespace App\Http\Api\V1\Admin;

use App\Domain\Audit\Audit;
use App\Domain\Order\CancellationRequest;
use App\Domain\Order\CancellationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Xử lý yêu cầu hủy đơn (UC-23). */
class CancellationAdminController
{
    public function __construct(private CancellationService $svc) {}

    public function index(Request $request): JsonResponse
    {
        $q = CancellationRequest::query()->with(['order:id,order_code,status,payment_method,payment_status,total_amount', 'user:id,name,email']);
        if ($s = $request->query('status')) {
            $q->where('status', $s);
        }
        $page = $q->orderByRaw("status <> 'pending'")->orderByDesc('id')->paginate(20)->withQueryString();

        return response()->json([
            'data' => collect($page->items())->map(fn (CancellationRequest $c) => $this->row($c))->all(),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }

    public function approve(Request $request, CancellationRequest $cancellationRequest): JsonResponse
    {
        $r = $this->svc->approve($cancellationRequest, $request->user());
        Audit::record('order.cancel_approved', $r, ['order_id' => $r->order_id]);

        return response()->json(['data' => $this->row($r->fresh(['order', 'user']))]);
    }

    public function reject(Request $request, CancellationRequest $cancellationRequest): JsonResponse
    {
        $d = $request->validate(['admin_note' => ['required', 'string', 'max:500']], attributes: ['admin_note' => 'lý do từ chối']);
        $r = $this->svc->reject($cancellationRequest, $request->user(), $d['admin_note']);
        Audit::record('order.cancel_rejected', $r, $d);

        return response()->json(['data' => $this->row($r->fresh(['order', 'user']))]);
    }

    /** @return array<string,mixed> */
    private function row(CancellationRequest $c): array
    {
        return [
            'id' => $c->id, 'reason' => $c->reason, 'status' => $c->status, 'status_label' => $c->statusLabel(), 'admin_note' => $c->admin_note,
            'refund_account' => $c->refundAccountText(), 'created_at' => $c->created_at?->toIso8601String(), 'processed_at' => $c->processed_at?->toIso8601String(),
            'customer' => $c->user ? ['name' => $c->user->name, 'email' => $c->user->email] : null,
            'order' => $c->order ? ['order_code' => $c->order->order_code, 'status' => $c->order->status->value, 'status_label' => $c->order->status->label(),
                'payment_method' => $c->order->payment_method->value, 'payment_status' => $c->order->payment_status->value, 'total_amount' => $c->order->total_amount] : null,
        ];
    }
}
