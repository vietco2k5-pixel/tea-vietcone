<?php

namespace App\Support;

class Money
{
    /** 700000 → "700.000 đ". */
    public static function vnd(int $amount): string
    {
        return number_format($amount, 0, ',', '.').' đ';
    }
}
