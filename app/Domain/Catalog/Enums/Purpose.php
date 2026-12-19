<?php

namespace App\Domain\Catalog\Enums;

enum Purpose: string
{
    case UongHangNgay = 'uong_hang_ngay';
    case QuaBieu = 'qua_bieu';

    public function label(): string
    {
        return match ($this) {
            self::UongHangNgay => 'Uống hằng ngày',
            self::QuaBieu => 'Quà biếu',
        };
    }
}
