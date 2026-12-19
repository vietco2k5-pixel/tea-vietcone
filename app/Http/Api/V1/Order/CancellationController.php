<?php

namespace App\Http\Api\V1\Order;

use App\Domain\Order\CancellationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Khách gửi yêu cầu hủy đơn (UC-09). */
class CancellationController
{
    public function store(Request $request, string $code, CancellationService $svc): JsonResponse
    {
        $d = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:500']], attributes: ['reason' => 'lý do hủy']);
        $r = $svc->request(OrderController::ownOrFail($request, $code), $request->user(), $d['reason']);

        return response()->json(['data' => ['id' => $r->id, 'status' => $r->status, 'reason' => $r->reason]], 201);
    }
}
