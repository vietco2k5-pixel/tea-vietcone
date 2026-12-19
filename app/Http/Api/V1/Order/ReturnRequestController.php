<?php

namespace App\Http\Api\V1\Order;

use App\Domain\Returns\ReturnRequest;
use App\Domain\Returns\ReturnService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Khách yêu cầu trả hàng (UC-10). */
class ReturnRequestController
{
    public function store(Request $request, string $code, ReturnService $svc): JsonResponse
    {
        $d = $request->validate([
            'reason' => ['required', Rule::in(array_keys(ReturnRequest::REASONS))],
            'items' => ['required', 'array', 'min:1'],
            'items.*.variant_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'note' => ['nullable', 'string', 'max:1000'],
        ], attributes: ['reason' => 'lý do trả hàng', 'items' => 'sản phẩm trả']);
        $r = $svc->request(OrderController::ownOrFail($request, $code), $request->user(), $d['reason'], $d['items'], $d['note'] ?? null);

        return response()->json(['data' => ['id' => $r->id, 'status' => $r->status, 'reason' => $r->reason, 'reason_label' => $r->reasonLabel()]], 201);
    }
}
