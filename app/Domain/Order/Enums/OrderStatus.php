<?php

namespace App\Domain\Order\Enums;

/** 11 trạng thái đơn hàng theo mô hình trạng thái mục IX tài liệu v2.0. */
enum OrderStatus: string
{
    case PendingPayment = 'pending_payment';
    case PendingVerification = 'pending_verification';
    case PendingConfirmation = 'pending_confirmation';
    case Confirmed = 'confirmed';
    case Processing = 'processing';
    case Shipping = 'shipping';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case DeliveryFailed = 'delivery_failed';
    case Returning = 'returning';
    case Returned = 'returned';

    public function label(): string
    {
        return match ($this) {
            self::PendingPayment => 'Chờ thanh toán',
            self::PendingVerification => 'Chờ xác minh thanh toán',
            self::PendingConfirmation => 'Chờ xác nhận',
            self::Confirmed => 'Đã xác nhận',
            self::Processing => 'Đang chuẩn bị hàng',
            self::Shipping => 'Đang giao',
            self::Completed => 'Hoàn thành',
            self::Cancelled => 'Đã hủy',
            self::DeliveryFailed => 'Giao không thành công',
            self::Returning => 'Đang hoàn hàng',
            self::Returned => 'Đã hoàn hàng',
        };
    }

    /** @return list<self> */
    public function allowedNext(): array
    {
        return match ($this) {
            self::PendingPayment => [self::PendingConfirmation, self::PendingVerification, self::Cancelled],
            self::PendingVerification => [self::PendingConfirmation, self::Cancelled],
            self::PendingConfirmation => [self::Confirmed, self::Cancelled, self::PendingPayment],
            self::Confirmed => [self::Processing, self::Cancelled],
            self::Processing => [self::Shipping],
            self::Shipping => [self::Completed, self::DeliveryFailed],
            self::DeliveryFailed => [self::Shipping, self::Returning],
            self::Returning => [self::Returned],
            self::Completed => [self::Returning],
            self::Cancelled, self::Returned => [],
        };
    }

    public function canMoveTo(self $to): bool
    {
        return in_array($to, $this->allowedNext(), true);
    }
}
