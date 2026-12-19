<?php

namespace App\Http\Api\V1\Cart;

use App\Domain\Cart\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Giỏ hàng (FR-05, UC-05). */
class CartController
{
    public function __construct(private CartService $cart) {}

    public function show(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->cart->summary($request->user())]);
    }

    public function update(Request $request, int $variant): JsonResponse
    {
        $d = $request->validate(['quantity' => ['required', 'integer', 'min:0', 'max:'.CartService::MAX_PER_LINE]]);
        $this->cart->setQuantity($request->user(), $variant, (int) $d['quantity']);

        return $this->show($request);
    }

    public function destroy(Request $request, int $variant): JsonResponse
    {
        $this->cart->removeVariants($request->user(), [$variant]);

        return $this->show($request);
    }

    /** Giỏ khách vãng lai: trình duyệt gửi danh sách, server trả giá và tồn hiện hành. */
    public function preview(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->cart->preview($this->items($request))]);
    }

    public function merge(Request $request): JsonResponse
    {
        $this->cart->merge($request->user(), $this->items($request));

        return $this->show($request);
    }

    /** @return array<int,array{variant_id:int,quantity:int}> */
    private function items(Request $request): array
    {
        return $request->validate([
            'items' => ['present', 'array', 'max:50'],
            'items.*.variant_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:'.CartService::MAX_PER_LINE],
        ])['items'];
    }
}
