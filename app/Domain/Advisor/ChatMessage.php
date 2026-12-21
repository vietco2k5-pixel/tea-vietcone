<?php

namespace App\Domain\Advisor;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatMessage extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['chat_session_id', 'role', 'content', 'mode', 'intent', 'criteria', 'suggested_variant_ids', 'knowledge_ids', 'latency_ms', 'guarded', 'metadata'];

    protected function casts(): array
    {
        return ['criteria' => 'array', 'suggested_variant_ids' => 'array', 'knowledge_ids' => 'array', 'guarded' => 'boolean', 'latency_ms' => 'integer', 'metadata' => 'array'];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(ChatSession::class, 'chat_session_id');
    }
}
