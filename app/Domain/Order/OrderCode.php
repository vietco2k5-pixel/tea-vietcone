<?php

namespace App\Domain\Order;

use Illuminate\Support\Str;

/** Mã đơn: CV + yymmdd + 4 ký tự [A-Z0-9], không trùng. */
class OrderCode
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public static function generate(): string
    {
        do {
            $suffix = '';
            for ($i = 0; $i < 4; $i++) {
                $suffix .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
            $code = 'CV'.now()->format('ymd').$suffix;
        } while (Order::query()->where('order_code', $code)->exists());

        return Str::upper($code);
    }
}
