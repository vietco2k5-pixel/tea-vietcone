<?php

namespace App\Domain\Payment\Sepay;

use Illuminate\Database\Eloquent\Model;

/** Nhật ký giao dịch SePay đã nhận (qua webhook hoặc hỏi API) và web đã xử lý ra sao. */
class SepayTransaction extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'sepay_id' => 'integer', 'created_at' => 'datetime'];
    }

    public function outcomeLabel(): string
    {
        return [
            'paid' => 'Ghi nhận thanh toán', 'duplicate' => 'Đã xử lý trước đó', 'refund_created' => 'Tiền trùng/sau hủy: tạo hoàn tiền',
            'reconciliation' => 'Chuyển sang đối soát', 'no_order' => 'Không thấy mã đơn', 'refund_completed' => 'Xác nhận đã hoàn tiền',
            'out_ignored' => 'Tiền ra không liên quan', 'error' => 'Lỗi xử lý',
        ][$this->outcome] ?? $this->outcome;
    }
}
