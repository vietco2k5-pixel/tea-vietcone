<?php

namespace App\Domain\Payment\Gateways;

/** Kết quả truy vấn MoMo đã chuẩn hóa. state: succeeded | failed | pending | unknown. */
final readonly class MomoResult
{
    /** @param array<string,mixed> $raw */
    public function __construct(
        public string $state,
        public ?int $amount,
        public ?string $transId,
        public int $resultCode,
        public array $raw,
    ) {}

    /** Mã kết quả MoMo → trạng thái. 0 thành công; 1000/7000/7002/9000 đang xử lý; còn lại thất bại. */
    public static function stateFor(int $resultCode): string
    {
        return match (true) {
            $resultCode === 0 => 'succeeded',
            in_array($resultCode, [1000, 7000, 7002, 9000], true) => 'pending',
            default => 'failed',
        };
    }

    /** Trạng thái giao dịch tương ứng khi thất bại: 1005 hết hạn, 1006 khách từ chối, còn lại failed. */
    public static function failureStatus(int $resultCode): string
    {
        return match ($resultCode) {
            1005 => 'expired',
            1003, 1006 => 'cancelled',
            default => 'failed',
        };
    }
}
