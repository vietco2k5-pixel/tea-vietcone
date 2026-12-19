<?php

namespace App\Domain\Payment;

/** Trạng thái từng giao dịch thanh toán. */
enum TransactionStatus: string
{
    case Initiated = 'initiated';
    case Pending = 'pending';
    case Succeeded = 'succeeded';
    case Failed = 'failed';
    case Expired = 'expired';
    case Cancelled = 'cancelled';
    case Unknown = 'unknown';

    public function label(): string
    {
        return match ($this) {
            self::Initiated => 'Đã khởi tạo',
            self::Pending => 'Đang chờ thanh toán',
            self::Succeeded => 'Thành công',
            self::Failed => 'Thất bại',
            self::Expired => 'Hết hạn',
            self::Cancelled => 'Đã hủy',
            self::Unknown => 'Chưa rõ kết quả',
        };
    }
}
