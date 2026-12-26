<?php

namespace App\Http\Api\V1\Order;

use App\Domain\Invoice\InvoicePdf;
use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Enums\PaymentMethod;
use App\Domain\Order\Order;
use App\Domain\Order\PlaceOrder;
use App\Domain\Payment\ExpireOverduePayments;
use App\Http\Api\V1\Checkout\CheckoutController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Đơn hàng của khách (FR-06, FR-08; UC-06, UC-08). */
class OrderController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $orders = Order::query()->where('user_id', $request->user()->id)->with('items')
            ->latest('id')->paginate(10);

        return OrderResource::collection($orders);
    }

    public function show(Request $request, string $code, ExpireOverduePayments $expire): OrderResource
    {
        $order = $this->own($request, $code);
        if ($order->status === OrderStatus::PendingPayment && $order->paymentExpired()) {
            $expire->run($order); // xử lý lười khi cron chưa kịp chạy
            $order->refresh();
        }

        return new OrderResource($order->load(['items', 'histories', 'payments', 'refunds', 'shipment.events']));
    }

    public function store(Request $request, PlaceOrder $place): JsonResponse
    {
        $key = (string) $request->header('Idempotency-Key');
        if ($key === '' || strlen($key) > 100) {
            throw ValidationException::withMessages(['idempotency_key' => 'Thiếu hoặc sai khóa chống đặt trùng.']);
        }
        $d = $request->validate([
            'address_id' => ['required', 'integer'],
            'payment_method' => ['required', Rule::in(PaymentMethod::selectableValues())],
            ...CheckoutController::buyNowRules(),
            'variant_ids' => ['required_without:items', 'array', 'min:1', 'max:50'],
            'variant_ids.*' => ['integer'],
            'note' => ['nullable', 'string', 'max:500'],
            'expected_total' => ['required', 'integer', 'min:0'],
        ], attributes: ['payment_method' => 'phương thức thanh toán', 'address_id' => 'địa chỉ giao hàng', 'items.*.quantity' => 'số lượng']);

        $order = $place->handle($request->user(), $d, $key);

        return (new OrderResource($order->load(['items', 'histories', 'payments'])))
            ->response()->setStatusCode($order->wasRecentlyCreated ? 201 : 200);
    }

    /** Phiếu bán hàng PDF (UC-25). */
    public function invoice(Request $request, string $code, InvoicePdf $pdf): Response
    {
        return $pdf->download($this->own($request, $code));
    }

    /** Chỉ chủ đơn mới thấy đơn; khác chủ trả 404 để không lộ mã đơn tồn tại. */
    public static function ownOrFail(Request $request, string $code): Order
    {
        return Order::query()->where('order_code', $code)->where('user_id', $request->user()->id)->firstOrFail();
    }

    private function own(Request $request, string $code): Order
    {
        return self::ownOrFail($request, $code);
    }
}
