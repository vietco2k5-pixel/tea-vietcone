<?php

namespace App\Domain\Returns;

use App\Domain\Order\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Yêu cầu trả hàng: pending → approved → received | rejected | closed. */
class ReturnRequest extends Model
{
    protected $guarded = ['id'];

    public const REASONS = [
        'chua_su_dung' => 'Sản phẩm chưa sử dụng, muốn đổi ý',
        'khong_con_nhu_cau' => 'Không còn nhu cầu',
        'khong_dung_mo_ta' => 'Sản phẩm không đúng mô tả',
        'san_pham_loi' => 'Sản phẩm lỗi, hư hỏng',
    ];

    /** Lý do thuộc lỗi của cửa hàng: được nhận cả sau 3 ngày. */
    public const STORE_FAULT = ['khong_dung_mo_ta', 'san_pham_loi'];

    protected function casts(): array
    {
        return ['items' => 'array'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reasonLabel(): string
    {
        return self::REASONS[$this->reason] ?? $this->reason;
    }

    public function statusLabel(): string
    {
        return ['pending' => 'Chờ duyệt', 'approved' => 'Đã duyệt, chờ nhận hàng', 'rejected' => 'Từ chối', 'received' => 'Đã nhận hàng trả', 'closed' => 'Đã đóng'][$this->status] ?? $this->status;
    }
}
