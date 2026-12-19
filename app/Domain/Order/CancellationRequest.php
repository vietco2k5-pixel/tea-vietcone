<?php

namespace App\Domain\Order;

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

    public function statusLabel(): string
    {
        return ['pending' => 'Chờ xử lý', 'approved' => 'Đã chấp nhận', 'rejected' => 'Đã từ chối', 'closed' => 'Đã đóng'][$this->status] ?? $this->status;
    }
}
