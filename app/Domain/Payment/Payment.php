<?php

namespace App\Domain\Payment;

use App\Domain\Order\Enums\PaymentMethod;
use App\Domain\Order\Order;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'method' => PaymentMethod::class,
            'status' => TransactionStatus::class,
            'expected_amount' => 'integer',
            'received_amount' => 'integer',
            'provider_expires_at' => 'datetime',
            'invalidated_at' => 'datetime',
            'paid_at' => 'datetime',
            'verified_at' => 'datetime',
            'raw' => 'array',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Giao dịch còn khả năng nhận tiền (PAY-06, PAY-07): chưa thành công và chưa bị xác định vô hiệu.
     * VietQR đã phát mã luôn còn khả năng nhận tiền vì khách có thể chuyển khoản bất cứ lúc nào (PAY-08).
     */
    public function isAlive(): bool
    {
        return $this->status !== TransactionStatus::Succeeded && $this->invalidated_at === null;
    }
}
