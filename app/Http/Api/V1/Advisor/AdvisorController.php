<?php

namespace App\Http\Api\V1\Advisor;

use App\Domain\Advisor\AdvisorService;
use App\Domain\Advisor\ChatMessage;
use App\Domain\Advisor\ChatSession;
use App\Domain\Advisor\ChatSession;
use App\Domain\Advisor\ConversationStore;
use App\Domain\Advisor\Criteria;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** API trợ lý chọn chè (UC-13, UC-14, UC-36). */
class AdvisorController
{
    private const GUEST_KEY = 'advisor.criteria';

    public function __construct(private readonly AdvisorService $advisor, private readonly ConversationStore $store) {}

    public function message(Request $request): JsonResponse
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'min:1', 'max:500'],
            'session_id' => ['sometimes', 'nullable', 'integer'],
        ], [], ['message' => 'câu hỏi']);
        $text = trim($data['message']);
        $user = $request->user('sanctum');

        $session = null;
        if ($user) {
            $session = $this->store->open($user, $data['session_id'] ?? null, $text);
            $previous = Criteria::fromArray($session->criteria ?? []);
        } else {
            $previous = Criteria::fromArray($request->hasSession() ? (array) $request->session()->get(self::GUEST_KEY, []) : []);
        }

        $started = microtime(true);
        $reply = $this->advisor->respond($text, $previous, $user);
        $latency = (int) round((microtime(true) - $started) * 1000);

        if ($session) {
            $this->store->record($session, $text, $reply, $latency);
        } elseif ($request->hasSession()) {
            $request->session()->put(self::GUEST_KEY, $reply->criteria->toArray());
        }

        return response()->json(['data' => [
            'session_id' => $session?->id,
            'reply' => $reply->text,
            'mode' => $reply->mode,
            'intent' => $reply->intent->value,
            'follow_up' => $reply->followUp,
            'products' => ProductCards::forMatches($reply->matches),
            'knowledge' => array_map(fn ($k) => ['id' => $k->id, 'title' => $k->title], $reply->knowledge),
        ]]);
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
