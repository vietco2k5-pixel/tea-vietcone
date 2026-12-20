<?php

namespace App\Http\Api\V1\Payment;

use App\Domain\Order\Enums\PaymentMethod;
use App\Domain\Payment\PaymentService;
use App\Http\Api\V1\Order\OrderController;
use App\Http\Api\V1\Order\OrderResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Thanh toán trực tuyến và đổi phương thức của khách (UC-07, UC-26). */
class PaymentController
{
    public function __construct(private PaymentService $payments) {}

    public function start(Request $request, string $code): JsonResponse
    {
        $d = $request->validate(['method' => ['required', Rule::in(['vietqr'])]]);
        $order = OrderController::ownOrFail($request, $code);
        $p = $this->payments->startOnline($order, PaymentMethod::from($d['method']));

        return response()->json(['data' => [
            'payment' => ['id' => $p->id, 'method' => $p->method->value, 'status' => $p->status->value, 'request_id' => $p->request_id],
            'pay_url' => $p->pay_url,
            'qr_url' => $p->qr_payload,
            'expires_at' => $order->fresh()->payment_expires_at?->toIso8601String(),
        ]]);
    }

    public function changeMethod(Request $request, string $code): OrderResource
    {
        $d = $request->validate(['method' => ['required', Rule::in(PaymentMethod::selectableValues())]]);
        $order = $this->payments->changeMethod(OrderController::ownOrFail($request, $code), PaymentMethod::from($d['method']), $request->user());

        return new OrderResource($order->load(['items', 'histories', 'payments']));
    }
}
