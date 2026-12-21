<?php

namespace App\Domain\Ai\Harness\Tools;

use App\Domain\Ai\Harness\Tool;
use App\Domain\Ai\Harness\ToolContext;
use App\Domain\Ai\Harness\ToolResult;
use App\Domain\Shipping\ShippingCalculator;
use App\Domain\Shipping\UnsupportedShippingArea;
use App\Support\Money;
use App\Support\Provinces;
use App\Support\VietnameseText;

/** Tính phí giao hàng theo tỉnh/thành và tiền hàng, theo đúng cấu hình vận chuyển của quản trị. */
class QuoteShipping implements Tool
{
    public function __construct(private readonly ShippingCalculator $shipping) {}

    public function name(): string
    {
        return 'quote_shipping';
    }

    public function scope(): string
    {
        return 'read_calc';
    }

    public function requiresLogin(): bool
    {
        return false;
    }

    public function description(): string
    {
        return 'Tính phí giao hàng tới một tỉnh/thành cho một mức tiền hàng, cho biết khu vực có nhận COD không và còn thiếu bao nhiêu để được miễn phí giao.';
    }

    public function parameters(): array
    {
        return ['type' => 'object', 'properties' => [
            'province' => ['type' => 'string', 'description' => 'Tên tỉnh/thành, ví dụ "Hà Nội", "TP Hồ Chí Minh"'],
            'subtotal' => ['type' => 'integer', 'description' => 'Tiền hàng VND (không biết thì bỏ trống)'],
        ], 'required' => ['province']];
    }

    public function run(array $args, ToolContext $ctx): ToolResult
    {
        $code = self::provinceCode((string) ($args['province'] ?? ''));
        if (! $code) {
            return ToolResult::denied('Không nhận ra tỉnh/thành. Hỏi lại khách tên tỉnh/thành theo danh mục 34 tỉnh/thành mới.', 'invalid');
        }
        $subtotal = max(0, (int) ($args['subtotal'] ?? 0));
        try {
            $q = $this->shipping->quote($code, $subtotal);
        } catch (UnsupportedShippingArea) {
            return ToolResult::ok(['province' => Provinces::name($code), 'supported' => false], 'Hiện cửa hàng chưa giao tới '.Provinces::name($code).'.');
        }
        $name = Provinces::name($code);
        $text = "Phí giao tới {$name} ({$q->zoneName}): ".($q->fee === 0 ? 'miễn phí' : Money::vnd($q->fee)).'.';
        if ($q->freeShippingRemaining) {
            $text .= ' Mua thêm '.Money::vnd($q->freeShippingRemaining).' để được miễn phí giao.';
        }
        $text .= $q->codEnabled ? ' Khu vực này có nhận thanh toán khi nhận hàng.' : ' Khu vực này chưa nhận thanh toán khi nhận hàng.';

        return ToolResult::ok(['province' => $name, 'supported' => true, 'subtotal' => $subtotal] + $q->toArray(), $text);
    }

    public static function provinceCode(string $name): ?string
    {
        $q = VietnameseText::ascii($name);
        $q = preg_replace('/\b(tinh|thanh pho|tp\.?|tp)\b/', ' ', $q);
        $q = trim(preg_replace('/\s+/', ' ', str_replace(['hcm', 'sai gon', 'sg'], 'ho chi minh', $q)));
        if ($q === '') {
            return null;
        }
        foreach (Provinces::all() as $code => $label) {
            $l = trim(preg_replace('/\b(tinh|thanh pho)\b/', ' ', VietnameseText::ascii($label)));
            if ($l === $q || str_contains($l, $q) || str_contains($q, $l)) {
                return (string) $code;
            }
        }

        return null;
    }
}
