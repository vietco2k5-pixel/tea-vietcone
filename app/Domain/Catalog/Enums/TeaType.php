<?php

namespace App\Domain\Catalog\Enums;

enum TeaType: string
{
    case MocCau = 'moc_cau';
    case NonTom = 'non_tom';
    case Dinh = 'dinh';
    case DacSan = 'dac_san';
    case TuyenChon = 'tuyen_chon';

    public function label(): string
    {
        return match ($this) {
            self::MocCau => 'Chè móc câu',
            self::NonTom => 'Chè nõn tôm',
            self::Dinh => 'Chè đinh',
            self::DacSan => 'Chè xanh đặc sản',
            self::TuyenChon => 'Trà tuyển chọn',
        };
    }
}
