<?php

namespace App\Domain\Ai;

use Illuminate\Database\Eloquent\Model;

/** Nhật ký kiểm toán mỗi lần trợ lý gọi công cụ. */
class AiToolLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['chat_session_id', 'user_id', 'tool', 'scope', 'arguments', 'status', 'result_summary', 'latency_ms'];

    protected function casts(): array
    {
        return ['arguments' => 'array', 'latency_ms' => 'integer'];
    }
}
