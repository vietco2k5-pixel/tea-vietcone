<?php

namespace App\Support;

use Illuminate\Support\Str;

class VietnameseText
{
    /** Bỏ dấu tiếng Việt, chuyển chữ thường, gộp khoảng trắng. Dùng cho tìm kiếm không dấu. */
    public static function ascii(string $text): string
    {
        $text = str_replace(['đ', 'Đ'], 'd', $text);
        $text = Str::ascii($text, 'vi');

        return trim(preg_replace('/\s+/', ' ', mb_strtolower($text)));
    }

    public static function slug(string $text): string
    {
        return Str::slug(self::ascii($text));
    }
}
