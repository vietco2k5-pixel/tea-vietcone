<?php

namespace App\Domain\Payment;

use App\Domain\Order\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Hồ sơ đối soát (UC-37): amount_mismatch, paid_after_cancel, expired_unverified, vietqr_expired, extra_transfer, unexpected_transfer. */
class Reconciliation extends Model
{
    protected $table = 'payment_reconciliations';

    protected $guarded = ['id'];

    public const REASONS = [
        'amount_mismatch' => 'Số tiền nhận khác số tiền đơn',
        'paid_after_cancel' => 'Nhận tiền sau khi đơn đã hủy',
        'expired_unverified' => 'Hết hạn nhưng chưa rõ kết quả thanh toán',
        'vietqr_expired' => 'Hết hạn VietQR, cần kiểm tra sao kê',
        'extra_transfer' => 'Nhận thêm chuyển khoản cho đơn đã thanh toán',
        'unexpected_transfer' => 'Nhận chuyển khoản cho đơn không dùng chuyển khoản QR',
    ];

    protected function casts(): array
    {
        return ['verified_amount' => 'integer', 'processed_at' => 'datetime'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function reasonLabel(): string
    {
        return self::REASONS[$this->reason] ?? $this->reason;
    }
}
