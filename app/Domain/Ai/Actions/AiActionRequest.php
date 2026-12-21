<?php

namespace App\Domain\Ai\Actions;

use App\Domain\Advisor\ChatSession;
use App\Domain\Order\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Đề xuất hành động của trợ lý AI (máy trạng thái):
 * awaiting_confirmation → (khách xác nhận) → executed | awaiting_admin_approval → executed | rejected;
 * ngoài ra dismissed (khách bỏ), expired (quá hạn), failed (giá đổi, hết hàng…).
 */
class AiActionRequest extends Model
{
    public const AWAITING_CONFIRMATION = 'awaiting_confirmation';

    public const AWAITING_ADMIN = 'awaiting_admin_approval';

    public const EXECUTED = 'executed';

    public const REJECTED = 'rejected';

    public const DISMISSED = 'dismissed';

    public const EXPIRED = 'expired';

    public const FAILED = 'failed';

    public const STATUS_LABELS = [
        self::AWAITING_CONFIRMATION => 'Chờ bạn xác nhận',
        self::AWAITING_ADMIN => 'Chờ cửa hàng duyệt',
        self::EXECUTED => 'Đã thực hiện',
        self::REJECTED => 'Cửa hàng từ chối',
        self::DISMISSED => 'Đã bỏ qua',
        self::EXPIRED => 'Đã hết hạn',
        self::FAILED => 'Không thực hiện được',
    ];

    public const TYPE_LABELS = ['place_order' => 'Đặt hàng', 'cancel_order' => 'Yêu cầu hủy đơn'];

    protected $fillable = ['user_id', 'chat_session_id', 'type', 'status', 'payload', 'preview', 'guardrail_reasons', 'order_id', 'result', 'decided_by', 'decided_at', 'decision_note', 'expires_at'];

    protected function casts(): array
    {
        return [
            'payload' => 'array', 'preview' => 'array', 'guardrail_reasons' => 'array', 'result' => 'array',
            'decided_at' => 'datetime', 'expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(ChatSession::class, 'chat_session_id');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
