<?php

namespace App\Domain\Shipping;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/** SHP-07: địa chỉ ngoài khu vực hỗ trợ không được đặt hàng. */
class UnsupportedShippingArea extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Cửa hàng chưa giao hàng tới tỉnh/thành này.');
    }

    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage(), 'code' => 'unsupported_area'], 422);
    }
}
