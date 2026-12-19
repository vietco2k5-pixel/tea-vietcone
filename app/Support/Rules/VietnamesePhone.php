<?php

namespace App\Support\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Số di động Việt Nam: 0xxxxxxxxx hoặc +84xxxxxxxxx (đầu số 3, 5, 7, 8, 9). */
class VietnamesePhone implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/^(0|\+84)(3|5|7|8|9)\d{8}$/', preg_replace('/[\s.]/', '', $value))) {
            $fail('Số điện thoại không hợp lệ (ví dụ: 0912345678).');
        }
    }

    public static function normalize(string $value): string
    {
        $digits = preg_replace('/[\s.]/', '', $value);

        return str_starts_with($digits, '+84') ? '0'.substr($digits, 3) : $digits;
    }
}
