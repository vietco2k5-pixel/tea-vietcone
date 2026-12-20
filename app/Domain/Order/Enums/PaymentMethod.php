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
            self::Momo => 'Ví MoMo (ngừng hỗ trợ)',
            self::VietQr => 'Chuyển khoản QR (SePay)',
        };
    }

    /** MoMo chỉ còn để hiển thị đơn cũ; đơn mới chọn COD hoặc chuyển khoản QR qua SePay. */
    public function selectable(): bool
    {
        return $this !== self::Momo;
    }

    /** @return list<string> */
    public static function selectableValues(): array
    {
        return array_values(array_map(fn (self $m) => $m->value, array_filter(self::cases(), fn (self $m) => $m->selectable())));
    }

    public function isOnline(): bool
    {
        return $this !== self::Cod;
    }
}
