<?php

namespace App\Http\Api\V1\Checkout;

use App\Domain\Cart\CartService;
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
            ...self::buyNowRules(),
            'address_id' => ['nullable', 'integer'],
            'province_code' => ['nullable', 'string', Rule::in(Provinces::codes())],
        ], attributes: ['items.*.quantity' => 'số lượng']);
        $province = $d['province_code'] ?? null;
        if (! empty($d['address_id'])) {
            $address = $request->user()->addresses()->find($d['address_id'])
                ?? throw ValidationException::withMessages(['address_id' => 'Địa chỉ giao hàng không hợp lệ.']);
            $province = $address->province_code;
        }

        return response()->json(['data' => $checkout->preview($request->user(), $d['variant_ids'] ?? null, $province, $d['items'] ?? null)]);
    }

    /**
     * Mua ngay một sản phẩm, không qua giỏ. Chỉ nhận biến thể và số lượng; giá, tồn luôn đọc lại ở máy chủ.
     *
     * @return array<string, list<mixed>>
     */
    public static function buyNowRules(): array
    {
        return [
            'items' => ['sometimes', 'prohibits:variant_ids', 'array', 'list', 'size:1'],
            'items.*.variant_id' => ['required', 'integer', 'min:1'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:'.CartService::MAX_PER_LINE],
        ];
    }
}
