<?php

namespace App\Domain\Catalog\Enums;

enum Taste: string
{
    case Diu = 'diu';
    case DiuNhe = 'diu_nhe';
    case DamVua = 'dam_vua';
    case Dam = 'dam';
    case ChuaXacDinh = 'chua_xac_dinh';

    public function label(): string
    {
        return match ($this) {
            self::Diu => 'Dịu',
            self::DiuNhe => 'Dịu nhẹ',
            self::DamVua => 'Đậm vừa',
            self::Dam => 'Đậm',
            self::ChuaXacDinh => 'Chưa xác định',
        };
    }
}
