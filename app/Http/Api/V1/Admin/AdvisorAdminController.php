<?php

namespace App\Http\Api\V1\Admin;

use App\Domain\Advisor\ChatMessage;
use App\Domain\Advisor\ChatSession;
use App\Http\Api\V1\Advisor\ProductCards;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Quản trị xem hội thoại AI để đánh giá chất lượng (chỉ đọc). Khách vãng lai không lưu hội thoại. */
class AdvisorAdminController
{
    public function index(Request $r): JsonResponse
    {
        $d = $r->validate(['mode' => ['nullable', 'in:agent,llm,rules']]);
        $lastMode = ChatMessage::query()->select('mode')->whereColumn('chat_session_id', 'chat_sessions.id')
            ->where('role', 'assistant')->orderByDesc('id')->limit(1);

        $page = ChatSession::query()->with('user:id,name,email')->withCount('messages')
            ->addSelect(['last_mode' => $lastMode])
            ->when($d['mode'] ?? null, fn ($q, $mode) => $q->where($lastMode, $mode))
            ->orderByDesc('last_message_at')->orderByDesc('id')->paginate(20);

        return response()->json([
            'data' => collect($page->items())->map(fn (ChatSession $s) => [
                'id' => $s->id, 'title' => $s->title,
                'customer' => $s->user?->name ?? 'Khách vãng lai', 'customer_email' => $s->user?->email,
                'messages_count' => $s->messages_count, 'last_mode' => $s->last_mode,
                'last_message_at' => $s->last_message_at?->toIso8601String(),
            ]),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $s = ChatSession::query()->with(['user:id,name,email', 'messages'])->findOrFail($id);

        return response()->json(['data' => [
            'id' => $s->id, 'title' => $s->title, 'customer' => $s->user?->name, 'customer_email' => $s->user?->email,
            'criteria' => $s->criteria,
            'messages' => $s->messages->map(fn (ChatMessage $m) => [
                'id' => $m->id, 'role' => $m->role, 'content' => $m->content, 'mode' => $m->mode, 'intent' => $m->intent,
                'latency_ms' => $m->latency_ms, 'guarded' => $m->guarded, 'criteria' => $m->criteria,
                'products' => ProductCards::forIds($m->suggested_variant_ids ?? []),
                'created_at' => $m->created_at?->toIso8601String(),
            ]),
        ]]);
    }
}
