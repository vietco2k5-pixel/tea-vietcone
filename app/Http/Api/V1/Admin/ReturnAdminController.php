<?php

namespace App\Http\Api\V1\Admin;

use App\Domain\Audit\Audit;
use App\Domain\Returns\ReturnRequest;
use App\Domain\Returns\ReturnService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Duyệt và nhận hàng trả (BPM-22). */
class ReturnAdminController
{
    public function __construct(private ReturnService $svc) {}

    public function index(Request $request): JsonResponse
    {
        $q = ReturnRequest::query()->with(['order.items', 'user:id,name,email']);
        if ($s = $request->query('status')) {
            $q->where('status', $s);
        }
        $page = $q->orderByRaw("status NOT IN ('pending','approved')")->orderByDesc('id')->paginate(20)->withQueryString();

        return response()->json([
            'data' => collect($page->items())->map(fn (ReturnRequest $r) => $this->row($r))->all(),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }

    public function approve(Request $request, ReturnRequest $returnRequest): JsonResponse
    {
        $r = $this->svc->approve($returnRequest, $request->user());
        Audit::record('order.return_approved', $r, []);

        return $this->ok($r);
    }

    public function reject(Request $request, ReturnRequest $returnRequest): JsonResponse
    {
        $d = $request->validate(['admin_note' => ['required', 'string', 'max:500']], attributes: ['admin_note' => 'lý do từ chối']);
        $r = $this->svc->reject($returnRequest, $request->user(), $d['admin_note']);
        Audit::record('order.return_rejected', $r, $d);

        return $this->ok($r);
    }

    public function receive(Request $request, ReturnRequest $returnRequest): JsonResponse
    {
        $d = $request->validate([
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.variant_id' => ['required', 'integer'],
            'lines.*.sellable_qty' => ['required', 'integer', 'min:0'],
            'lines.*.damaged_qty' => ['required', 'integer', 'min:0'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        $r = $this->svc->receive($returnRequest, $request->user(), $d['lines'], $d['note'] ?? null);
        Audit::record('order.return_received', $r, $d);

        return $this->ok($r);
    }

    private function ok(ReturnRequest $r): JsonResponse
    {
        return response()->json(['data' => $this->row($r->fresh(['order.items', 'user']))]);
    }

    /** @return array<string,mixed> */
    private function row(ReturnRequest $r): array
    {
        $names = $r->order?->items->keyBy('variant_id');

        return [
            'id' => $r->id, 'reason' => $r->reason, 'reason_label' => $r->reasonLabel(), 'status' => $r->status, 'status_label' => $r->statusLabel(),
            'note' => $r->note, 'admin_note' => $r->admin_note, 'created_at' => $r->created_at?->toIso8601String(),
            'items' => collect($r->items)->map(fn ($i) => $i + ['product_name' => $names?->get($i['variant_id'])?->product_name,
                'variant_label' => $names?->get($i['variant_id'])?->variant_label, 'unit_price' => $names?->get($i['variant_id'])?->unit_price])->all(),
            'customer' => $r->user ? ['name' => $r->user->name, 'email' => $r->user->email] : null,
            'order' => $r->order ? ['order_code' => $r->order->order_code, 'status' => $r->order->status->value, 'status_label' => $r->order->status->label(),
                'delivery_completed_at' => $r->order->delivery_completed_at?->toIso8601String()] : null,
        ];
    }
}
