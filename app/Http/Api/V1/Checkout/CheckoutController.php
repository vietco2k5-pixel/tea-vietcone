<?php

namespace App\Http\Api\V1\Checkout;

use App\Domain\Order\Checkout;
use App\Support\Provinces;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Xem lại đơn trước khi đặt: dòng hàng, phí, tổng, phương thức được phép (BPM-07). */
class CheckoutController
{
    public function preview(Request $request, Checkout $checkout): JsonResponse
    {
        $d = $request->validate([
            'variant_ids' => ['nullable', 'array', 'max:50'],
            'variant_ids.*' => ['integer'],
            'address_id' => ['nullable', 'integer'],
            'province_code' => ['nullable', 'string', Rule::in(Provinces::codes())],
        ]);
        $province = $d['province_code'] ?? null;
        if (! empty($d['address_id'])) {
            $address = $request->user()->addresses()->find($d['address_id'])
                ?? throw ValidationException::withMessages(['address_id' => 'Địa chỉ giao hàng không hợp lệ.']);
            $province = $address->province_code;
        }

        return response()->json(['data' => $checkout->preview($request->user(), $d['variant_ids'] ?? null, $province)]);
    }
}
