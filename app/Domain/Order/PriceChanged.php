<?php

namespace App\Domain\Order;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/** Giá hoặc phí đã đổi so với lúc khách xem lại đơn: không tạo đơn, trả số mới (409). */
class PriceChanged extends RuntimeException
{
    public function __construct(public readonly int $subtotal, public readonly int $shippingFee, public readonly int $total)
    {
        parent::__construct('Giá hoặc phí vận chuyển vừa thay đổi. Vui lòng kiểm tra lại tổng tiền trước khi đặt.');
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(), 'code' => 'price_changed',
            'subtotal' => $this->subtotal, 'shipping_fee' => $this->shippingFee, 'total' => $this->total,
        ], 409);
    }
}
