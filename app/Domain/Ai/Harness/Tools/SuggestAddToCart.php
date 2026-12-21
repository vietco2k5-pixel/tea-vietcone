<?php

namespace App\Domain\Ai\Harness\Tools;

use App\Domain\Ai\Harness\Tool;
use App\Domain\Ai\Harness\ToolContext;
use App\Domain\Ai\Harness\ToolResult;
use App\Domain\Cart\CartService;
use App\Http\Api\V1\Advisor\ProductCards;
use App\Support\Money;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/** Đưa thẻ "Thêm vào giỏ" để khách tự bấm. Không ghi gì phía máy chủ (giỏ của khách do khách thao tác). */
class SuggestAddToCart implements Tool
{
    public function __construct(private readonly CartService $cart) {}

    public function name(): string
    {
        return 'suggest_add_to_cart';
    }

    public function scope(): string
    {
        return 'propose_client';
    }

    public function requiresLogin(): bool
    {
        return false;
    }

    public function description(): string
    {
        return 'Khi khách muốn thêm một sản phẩm vào giỏ: hiện thẻ có nút "Thêm vào giỏ" để khách tự bấm. variant_id lấy từ kết quả search_products hoặc get_product_detail.';
    }

    public function parameters(): array
    {
        return ['type' => 'object', 'properties' => [
            'variant_id' => ['type' => 'integer'],
            'quantity' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 20],
        ], 'required' => ['variant_id']];
    }

    public function run(array $args, ToolContext $ctx): ToolResult
    {
        $qty = max(1, min(20, (int) ($args['quantity'] ?? 1)));
        try {
            $v = $this->cart->purchasableVariant((int) ($args['variant_id'] ?? 0));
        } catch (ModelNotFoundException) {
            return ToolResult::denied('Sản phẩm không còn bán. Hãy tìm lại bằng search_products.', 'invalid');
        }
        $avail = $v->available();
        if ($avail < $qty) {
            return ToolResult::ok(['added' => false, 'available' => $avail], $avail > 0 ? "{$v->product->name} chỉ còn {$avail} sản phẩm." : "{$v->product->name} đã hết hàng.");
        }
        $card = ProductCards::forIds([$v->id])[0] ?? null;

        return ToolResult::ok(
            ['card_shown' => true, 'variant_id' => $v->id, 'quantity' => $qty, 'price' => $v->price, 'line_total' => $v->price * $qty, 'note' => 'Khách bấm nút trên thẻ để thêm vào giỏ.'],
            "Bạn bấm \"Thêm vào giỏ\" bên dưới để thêm {$qty} × {$v->product->name} ({$v->label()}), ".Money::vnd($v->price * $qty).'.',
            [['type' => 'cart_add', 'quantity' => $qty, 'product' => $card]],
        );
    }
}
