<?php

namespace App\Domain\Payment;

/** Ngân hàng nhận tiền hoàn (mã BIN theo chuẩn VietQR/NAPAS) để quản trị viên quét QR chuyển trả. */
final class Banks
{
    /** @var array<string,string> BIN => tên */
    public const ALL = [
        '970436' => 'Vietcombank', '970415' => 'VietinBank', '970418' => 'BIDV', '970405' => 'Agribank', '970422' => 'MB Bank',
        '970407' => 'Techcombank', '970416' => 'ACB', '970432' => 'VPBank', '970423' => 'TPBank', '970403' => 'Sacombank',
        '970437' => 'HDBank', '970441' => 'VIB', '970443' => 'SHB', '970448' => 'OCB', '970426' => 'MSB', '970440' => 'SeABank',
        '970449' => 'LPBank', '970431' => 'Eximbank', '970428' => 'Nam A Bank',
    ];

    public static function name(?string $bin): ?string
    {
        return $bin ? (self::ALL[$bin] ?? $bin) : null;
    }

    /** @return list<array{value:string,label:string}> */
    public static function options(): array
    {
        return array_map(fn ($v, $l) => ['value' => (string) $v, 'label' => $l], array_keys(self::ALL), self::ALL);
    }
}
