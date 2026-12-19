<?php

namespace App\Domain\Advisor;

use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Lưu hội thoại của khách đăng nhập (FR-32). Hội thoại của người khác coi như không tồn tại (AI-07). */
class ConversationStore
{
    /** @throws ModelNotFoundException */
    public function find(User $u, int $id): ChatSession
    {
        return ChatSession::query()->where('user_id', $u->id)->findOrFail($id);
    }

    public function open(User $u, ?int $id, string $firstQuestion): ChatSession
    {
        return $id !== null
            ? $this->find($u, $id)
            : ChatSession::query()->create(['user_id' => $u->id, 'title' => Str::limit(trim($firstQuestion), 60, '…'), 'criteria' => null]);
    }

    public function record(ChatSession $s, string $question, AdvisorReply $reply, int $latencyMs): void
    {
        DB::transaction(function () use ($s, $question, $reply, $latencyMs) {
            $s->messages()->create(['role' => 'user', 'content' => $question]);
            $s->messages()->create([
                'role' => 'assistant',
                'content' => $reply->text,
                'mode' => $reply->mode,
                'intent' => $reply->intent->value,
                'criteria' => $reply->criteria->toArray(),
                'suggested_variant_ids' => array_map(fn (ProductMatch $m) => $m->variant->id, $reply->matches),
                'knowledge_ids' => array_map(fn ($k) => $k->id, $reply->knowledge),
                'latency_ms' => $latencyMs,
                'guarded' => $reply->guarded,
            ]);
            $s->update(['criteria' => $reply->criteria->toArray(), 'last_message_at' => now()]);
        });
    }
}
