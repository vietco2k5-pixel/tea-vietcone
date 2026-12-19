<?php

namespace App\Domain\Payment;

use App\Domain\Order\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Hoàn tiền: pending → processing → completed | failed. */
class Refund extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'processed_at' => 'datetime'];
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

    /** Số tiền còn hoàn được: đã nhận trừ các khoản hoàn chưa thất bại. Đơn COD chưa thu tiền thì 0. */
    public static function refundableFor(Order $order): int
    {
        $paid = (int) $order->payments()->where('status', TransactionStatus::Succeeded->value)->sum('received_amount');
        $refunded = (int) $order->refunds()->where('status', '!=', 'failed')->sum('amount');

        return max(0, $paid - $refunded);
    }
}
