<?php

namespace App\Domain\Order\Enums;

/** Trạng thái thanh toán tổng thể của đơn. */
enum PaymentStatus: string
{
    case Unpaid = 'unpaid';
    case Pending = 'pending';
    case PendingVerification = 'pending_verification';
    case Paid = 'paid';
    case RefundPending = 'refund_pending';
    case PartiallyRefunded = 'partially_refunded';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Chưa thanh toán',
            self::Pending => 'Đang chờ thanh toán',
            self::PendingVerification => 'Chờ xác minh',
            self::Paid => 'Đã thanh toán',
            self::RefundPending => 'Chờ hoàn tiền',
            self::PartiallyRefunded => 'Đã hoàn một phần',
            self::Refunded => 'Đã hoàn tiền',
        };
    }
}
