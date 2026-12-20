<?php

namespace App\Domain\Advisor\Llm;

/** Xóa thông tin cá nhân trước khi gửi LLM (AI-12): email, số điện thoại VN, dãy 12–19 chữ số (số thẻ). */
class PiiScrubber
{
    public const MASK = '[đã ẩn]';

    public static function scrub(string $text): string
    {
        $text = preg_replace('/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/u', self::MASK, $text);
        // Dãy số dài (số thẻ) trước, cho phép khoảng trắng hoặc gạch ngang giữa các nhóm.
        $text = preg_replace('/(?<!\d)(?:\d[ \-]?){11,18}\d(?!\d)/', self::MASK, $text);
        // Số điện thoại VN: 0xxxxxxxxx hoặc +84xxxxxxxxx, có thể chia nhóm.
        $text = preg_replace('/(?<![\d+])(?:\+?84|0)(?:[ .\-]?\d){9}(?!\d)/', self::MASK, $text);

        // Số di động thiếu số 0 đầu: 9 chữ số bắt đầu bằng 3, 5, 7, 8, 9.
        $text = preg_replace('/(?<![\d.,])[35789]\d{8}(?![\d.,]?\d)/', self::MASK, $text);

        return $text;
    }
}
