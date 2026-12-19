<?php

namespace App\Domain\Order\Enums;

enum PaymentMethod: string
{
    case Cod = 'cod';
    case Momo = 'momo';
    case VietQr = 'vietqr';

    public function label(): string
    {
        return match ($this) {
            self::Cod => 'Thanh toán khi nhận hàng (COD)',
            self::Momo => 'Ví MoMo',
            self::VietQr => 'Chuyển khoản VietQR',
        };
    }

    public function isOnline(): bool
    {
        return $this !== self::Cod;
    }
}
