<?php

namespace App\Support;

/** Chặn chèn công thức khi mở CSV bằng Excel: ô chữ bắt đầu bằng = + - @ được thêm dấu ' phía trước. */
final class CsvCell
{
    public static function safe(string|int|float|null $value): string|int|float|null
    {
        if (is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@'], true)) {
            return "'".$value;
        }

        return $value;
    }
}
