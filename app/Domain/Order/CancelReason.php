<?php

namespace App\Domain\Order;

/** Lý do hủy đơn khách được chọn; chỉ "Khác" mới cho tự nhập. */
final class CancelReason
{
    public const OTHER = 'khac';

    /** @var array<string,string> */
    public const ALL = [
        'doi_phuong_thuc' => 'Muốn đổi phương thức thanh toán',
        'khong_con_nhu_cau' => 'Không còn nhu cầu mua',
        'tim_duoc_thay_the' => 'Đã tìm được sản phẩm thay thế',
        'dat_nham' => 'Đặt nhầm sản phẩm hoặc số lượng',
        'sai_dia_chi' => 'Muốn đổi địa chỉ hoặc thông tin nhận hàng',
        'thoi_gian_giao' => 'Thời gian giao hàng không phù hợp',
        'khac' => 'Khác',
    ];

    public static function text(string $code, ?string $note): string
    {
        return $code === self::OTHER ? 'Khác: '.trim((string) $note) : self::ALL[$code];
    }

    /** @return list<array{value:string,label:string}> */
    public static function options(): array
    {
        return array_map(fn ($v, $l) => ['value' => $v, 'label' => $l], array_keys(self::ALL), self::ALL);
    }
}
