<?php

namespace App\Domain\Order;

use App\Domain\Payment\Banks;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Yêu cầu hủy của khách: pending → approved | rejected | closed (CAN-02..CAN-10). */
class CancellationRequest extends Model
{
    protected $table = 'order_cancellation_requests';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['processed_at' => 'datetime'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    /** "Vietcombank · 0123456789 · NGUYEN VAN A" hoặc null khi khách không khai (đơn chưa trả tiền). */
    public function refundAccountText(): ?string
    {
        return $this->refund_account_no ? implode(' · ', array_filter([Banks::name($this->refund_bank), $this->refund_account_no, $this->refund_account_name])) : null;
    }

    public function statusLabel(): string
    {
        return ['pending' => 'Chờ xử lý', 'approved' => 'Đã chấp nhận', 'rejected' => 'Đã từ chối', 'closed' => 'Đã đóng'][$this->status] ?? $this->status;
    }
}
