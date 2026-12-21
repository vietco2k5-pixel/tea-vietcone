<?php

namespace App\Domain\Ai\Guardrails;

use App\Domain\Order\Enums\PaymentMethod;
use App\Support\VietnameseText;

/** Quy tắc bắt buộc quản trị viên duyệt (Human-in-the-Loop) cho đơn do trợ lý AI soạn. */
class HitlPolicy
{
    public const LABELS = [
        'high_value' => 'Giá trị đơn lớn',
        'bulk_quantity' => 'Mua số lượng lớn (sỉ)',
        'cod_high_value' => 'Thanh toán khi nhận hàng với giá trị lớn',
        'special_request' => 'Có yêu cầu đặc biệt (hóa đơn VAT, chiết khấu, in logo, giao gấp…)',
    ];

    private const SPECIAL = '/\b(vat|hoa don (do|gtgt|cong ty|tai chinh)|xuat hoa don|ma so thue|chiet khau|giam gia|khuyen mai rieng|in logo|khac (chu|ten|logo)|thiep rieng|giao (gap|hoa toc|nhanh trong ngay)|hen gio|giao truoc \d|dong goi rieng)\b/';

    /**
     * @param  list<int>  $quantities
     * @return list<string> mã lý do (rỗng = được tự động tạo đơn khi khách xác nhận)
     */
    public static function reasons(int $total, array $quantities, PaymentMethod $method, ?string $note): array
    {
        $c = config('ai.hitl');
        $r = [];
        if ($total >= (int) $c['max_total']) {
            $r[] = 'high_value';
        }
        if (($quantities !== [] && max($quantities) >= (int) $c['line_quantity']) || array_sum($quantities) >= (int) $c['total_quantity']) {
            $r[] = 'bulk_quantity';
        }
        if ($method === PaymentMethod::Cod && $total >= (int) $c['cod_max_total']) {
            $r[] = 'cod_high_value';
        }
        if ($note !== null && preg_match(self::SPECIAL, VietnameseText::ascii($note))) {
            $r[] = 'special_request';
        }

        return $r;
    }

    /** @param list<string> $codes @return list<string> */
    public static function labels(array $codes): array
    {
        return array_values(array_map(fn ($c) => self::LABELS[$c] ?? $c, $codes));
    }
}
