<?php

namespace App\Domain\Advisor;

use App\Domain\Catalog\ProductVariant;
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

    /**
     * Lịch sử gửi cho agent: tối đa $max tin gần nhất (đọc toàn bộ phiên từ CSDL) và "neo" đầu phiên
     * (câu hỏi đầu tiên + tiêu chí đã biết) để không quên ngữ cảnh khi phiên dài.
     *
     * @return array{history: list<array{role: string, content: string}>, anchor: ?string}
     */
    public function history(ChatSession $s, int $max = 24): array
    {
        $all = $s->messages()->get(['role', 'content', 'suggested_variant_ids'])
            ->map(fn ($m) => ['role' => $m->role, 'content' => $m->content.self::productNote($m->suggested_variant_ids ?? [])])->all();
        $recent = array_slice($all, -$max);
        $anchor = [];
        if (count($all) > $max && ($first = collect($all)->firstWhere('role', 'user'))) {
            $anchor[] = 'Câu hỏi đầu tiên của khách: '.$first['content'];
        }
        $criteria = array_filter((array) $s->criteria, fn ($v) => $v !== null && $v !== []);
        if ($criteria !== []) {
            $anchor[] = 'Tiêu chí khách đã nêu: '.json_encode($criteria, JSON_UNESCAPED_UNICODE);
        }

        return ['history' => $recent, 'anchor' => $anchor ? implode("\n", $anchor) : null];
    }

    /**
     * Ghi chú thẻ sản phẩm đã hiện ở lượt trước (variant_id + tên) để agent đặt hàng tiếp mà không phải tìm lại.
     *
     * @param  list<int>  $variantIds
     */
    public static function productNote(array $variantIds): string
    {
        if ($variantIds === []) {
            return '';
        }
        $names = ProductVariant::query()->with('product')->whereIn('id', $variantIds)->get()
            ->map(fn ($v) => "variant_id={$v->id} {$v->product->name} ({$v->label()})")->implode('; ');

        return $names === '' ? '' : "\n[Thẻ sản phẩm đã hiện: {$names}]";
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
                'suggested_variant_ids' => array_keys($reply->productReasons()),
                'knowledge_ids' => array_map(fn ($k) => $k->id, $reply->knowledge),
                'latency_ms' => $latencyMs,
                'guarded' => $reply->guarded,
                'metadata' => ($reply->cards || $reply->sources || $reply->trace) ? ['cards' => $reply->cards, 'sources' => $reply->sources, 'trace' => $reply->trace] : null,
            ]);
            $s->update(['criteria' => $reply->criteria->toArray(), 'last_message_at' => now()]);
        });
    }
}
