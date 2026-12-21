<?php

namespace App\Domain\Ai\Harness\Tools;

use App\Domain\Ai\Harness\Tool;
use App\Domain\Ai\Harness\ToolContext;
use App\Domain\Ai\Harness\ToolResult;
use App\Domain\Cart\CartService;
use App\Support\Money;

/** Xem giỏ hàng của chính khách đang đăng nhập. */
class ViewCart implements Tool
{
    public function __construct(private readonly CartService $cart) {}

    public function name(): string
    {
        return 'view_cart';
    }

    public function scope(): string
    {
        return 'read_db';
    }

    public function requiresLogin(): bool
    {
        return true;
    }

    public function description(): string
    {
        return 'Xem giỏ hàng hiện tại của khách: sản phẩm, số lượng, giá hiện hành, tạm tính, cảnh báo hết hàng.';
    }

    public function parameters(): array
    {
        return ['type' => 'object', 'properties' => new \stdClass];
    }

    public function run(array $args, ToolContext $ctx): ToolResult
    {
        $s = $this->cart->summary($ctx->user);
        if ($s['lines'] === []) {
            return ToolResult::ok(['lines' => [], 'subtotal' => 0], 'Giỏ hàng của bạn đang trống.');
        }
        $lines = array_map(fn ($l) => ['variant_id' => $l['variant_id'], 'product' => $l['product']['name'], 'variant' => $l['label'], 'sku' => $l['sku'],
            'price' => $l['price'], 'quantity' => $l['quantity'], 'line_total' => $l['price'] * $l['quantity']], $s['lines']);
        $text = "Giỏ hàng của bạn:\n".implode("\n", array_map(fn ($l) => "• {$l['quantity']} × {$l['product']} ({$l['variant']}): ".Money::vnd($l['line_total']), $lines))
            ."\nTạm tính: ".Money::vnd($s['subtotal']).'.';

        return ToolResult::ok(['lines' => $lines, 'subtotal' => $s['subtotal'], 'warnings' => $s['warnings']], $text,
            [['type' => 'link', 'label' => 'Mở giỏ hàng', 'url' => '/gio-hang']]);
    }
}
