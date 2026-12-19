<?php

namespace App\Domain\Catalog\Enums;

enum Packaging: string
{
    case Goi = 'goi';
    case Hop = 'hop';
    case TuiLoc = 'tui_loc';
    case Hu = 'hu';

    public function label(): string
    {
        return match ($this) {
            self::Goi => 'Gói',
            self::Hop => 'Hộp',
            self::TuiLoc => 'Túi lọc',
            self::Hu => 'Hũ',
        };
    }
}
