<?php

namespace App\Domain\Payment;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/** Từ chối thanh toán/đổi phương thức, kèm mã lý do để giao diện hiển thị đúng. */
class PaymentNotAllowed extends RuntimeException
{
    public function __construct(string $message, public readonly string $reason)
    {
        parent::__construct($message);
    }

    public static function inProgress(): self
    {
        return new self('Giao dịch trước vẫn đang chờ kết quả. Vui lòng đợi giao dịch đó kết thúc.', 'payment_in_progress');
    }

    public static function expired(): self
    {
        return new self('Đơn đã quá hạn thanh toán.', 'payment_expired');
    }

    public static function vietQrIssued(): self
    {
        return new self('Mã chuyển khoản VietQR đã được tạo và vẫn có thể nhận tiền, nên không thể đổi phương thức.', 'vietqr_issued');
    }

    public static function notAllowed(string $message = 'Đơn hiện không thể thanh toán hoặc đổi phương thức.'): self
    {
        return new self($message, 'payment_not_allowed');
    }

    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage(), 'code' => $this->reason], 422);
    }
}
