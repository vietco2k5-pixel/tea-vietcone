<?php

namespace App\Http\Api\V1\Advisor;

use App\Domain\Advisor\ChatMessage;
use App\Domain\Advisor\ChatSession;
use App\Domain\Advisor\ConversationStore;
use App\Domain\Advisor\Criteria;
use App\Domain\Ai\Actions\ActionGate;
use App\Domain\Ai\Actions\ActionPresenter;
use App\Domain\Ai\Actions\AiActionRequest;
use App\Domain\Ai\AssistantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** API trợ lý chè (UC-13, UC-14, UC-36): agent gọi công cụ + RAG, dự phòng chế độ luật. */
class AdvisorController
{
    private const GUEST_KEY = 'advisor.criteria';

    private const GUEST_HISTORY = 'advisor.history';

    public function __construct(private readonly AssistantService $assistant, private readonly ConversationStore $store) {}

    public function message(Request $request): JsonResponse
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'min:1', 'max:500'],
            'session_id' => ['sometimes', 'nullable', 'integer'],
        ], [], ['message' => 'câu hỏi']);
        $text = trim($data['message']);
        $user = $request->user('sanctum');

        $session = null;
        $max = (int) config('ai.harness.history_messages', 24);
        $anchor = null;
        if ($user) {
            $session = $this->store->open($user, $data['session_id'] ?? null, $text);
            $previous = Criteria::fromArray($session->criteria ?? []);
            ['history' => $history, 'anchor' => $anchor] = $this->store->history($session, $max);
        } else {
            $previous = Criteria::fromArray($request->hasSession() ? (array) $request->session()->get(self::GUEST_KEY, []) : []);
            $history = $request->hasSession() ? array_values((array) $request->session()->get(self::GUEST_HISTORY, [])) : [];
        }

        $started = microtime(true);
        $reply = $this->assistant->respond($text, $previous, $user, $session, $history, $anchor);
        $latency = (int) round((microtime(true) - $started) * 1000);

        if ($session) {
            $this->store->record($session, $text, $reply, $latency);
        } elseif ($request->hasSession()) {
            $request->session()->put(self::GUEST_KEY, $reply->criteria->toArray());
            $history[] = ['role' => 'user', 'content' => $text];
            $history[] = ['role' => 'assistant', 'content' => $reply->text.ConversationStore::productNote(array_keys($reply->productReasons()))];
            $request->session()->put(self::GUEST_HISTORY, array_slice($history, -$max));
        }

        return response()->json(['data' => [
            'session_id' => $session?->id,
            'reply' => $reply->text,
            'mode' => $reply->mode,
            'intent' => $reply->intent->value,
            'follow_up' => $reply->followUp,
            'products' => self::products($reply->productReasons()),
            'knowledge' => array_map(fn ($k) => ['id' => $k->id, 'title' => $k->title], $reply->knowledge),
            'cards' => self::freshCards($reply->cards),
            'sources' => $reply->sources,
        ]]);
    }

    /** @param array<int, list<string>> $reasons */
    private static function products(array $reasons): array
    {
        return ProductCards::forIds(array_keys($reasons), $reasons);
    }

    /**
     * Thẻ đề xuất luôn đọc lại trạng thái mới nhất (khách có thể đã xác nhận, quản trị đã duyệt).
     *
     * @param  list<array<string, mixed>>  $cards
     * @return list<array<string, mixed>>
     */
    public static function freshCards(array $cards, ?int $userId = null): array
    {
        return array_values(array_map(function ($c) use ($userId) {
            if (($c['type'] ?? '') !== 'action' || ! isset($c['id'])) {
                return $c;
            }
            $a = AiActionRequest::query()->when($userId, fn ($q) => $q->where('user_id', $userId))->find($c['id']);

            return $a ? ActionPresenter::card(app(ActionGate::class)->refresh($a)) : $c;
        }, $cards));
    }

    public function index(Request $request): JsonResponse
    {
        $page = $request->user()->hasMany(ChatSession::class)->getQuery()
            ->withCount('messages')
            ->orderByDesc('last_message_at')->orderByDesc('id')
            ->paginate(20);

        return response()->json([
            'data' => collect($page->items())->map(fn ($s) => [
                'id' => $s->id, 'title' => $s->title, 'messages_count' => $s->messages_count,
                'last_message_at' => $s->last_message_at?->toIso8601String(),
            ]),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $s = $this->store->find($request->user(), $id);

        return response()->json(['data' => [
            'id' => $s->id,
            'title' => $s->title,
            'criteria' => $s->criteria ?? Criteria::fromArray([])->toArray(),
            'messages' => $s->messages->map(fn (ChatMessage $m) => [
                'id' => $m->id,
                'role' => $m->role,
                'content' => $m->content,
                'mode' => $m->mode,
                'intent' => $m->intent,
                'products' => ProductCards::forIds($m->suggested_variant_ids ?? []),
                'cards' => self::freshCards($m->metadata['cards'] ?? [], $request->user()->id),
                'sources' => $m->metadata['sources'] ?? [],
                'created_at' => $m->created_at?->toIso8601String(),
            ]),
        ]]);
    }

    public function destroy(Request $request, int $id): Response
    {
        $this->store->find($request->user(), $id)->delete();

        return response()->noContent();
    }
}
