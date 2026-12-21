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

    /** Ảnh VietQR để quản trị viên quét chuyển tiền hoàn cho khách, nội dung "HOAN <mã đơn>". */
    public function qrUrl(): ?string
    {
        if (! $this->bank || ! $this->account_no || ! in_array($this->status, ['pending', 'processing'], true)) {
            return null;
        }
        $q = http_build_query(['amount' => $this->amount, 'addInfo' => 'HOAN '.$this->order?->order_code, 'accountName' => (string) $this->account_name], '', '&', PHP_QUERY_RFC3986);

        return 'https://img.vietqr.io/image/'.rawurlencode($this->bank).'-'.rawurlencode($this->account_no).'-compact2.png?'.$q;
    }

    public function kindLabel(): string
    {
        return $this->kind === 'duplicate' ? 'Trả lại tiền chuyển trùng/thừa' : 'Hoàn tiền đơn hàng';
    }

    /** Số tiền còn hoàn được: đã nhận trừ các khoản hoàn chưa thất bại. Đơn COD chưa thu tiền thì 0. */
    public static function refundableFor(Order $order): int
    {
        $paid = (int) $order->payments()->where('status', TransactionStatus::Succeeded->value)->sum('received_amount');
        $refunded = (int) $order->refunds()->where('kind', 'order')->where('status', '!=', 'failed')->sum('amount');

        return max(0, $paid - $refunded);
    }
}
