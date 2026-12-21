<?php

namespace App\Http\Api\V1\Admin;

use App\Domain\Advisor\ChatMessage;
use App\Domain\Advisor\Llm\OrcaRouterClient;
use App\Domain\Ai\Actions\ActionGate;
use App\Domain\Ai\Actions\ActionPresenter;
use App\Domain\Ai\Actions\AiActionRequest;
use App\Domain\Ai\AiToolLog;
use App\Domain\Ai\Kb\Embedder;
use App\Domain\Ai\Kb\KbChunk;
use App\Domain\Ai\Kb\KbDocument;
use App\Domain\Ai\Kb\KbSync;
use App\Domain\Settings\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Trung tâm AI cho quản trị: hàng đợi duyệt (cổng ghi 2), kho tri thức, nhật ký công cụ, chỉ số. */
class AiAdminController
{
    public function __construct(private readonly ActionGate $gate) {}

    public function overview(OrcaRouterClient $llm, Embedder $embedder): JsonResponse
    {
        $count = fn (string $status) => AiActionRequest::query()->where('status', $status)->count();
        $since = now()->subDays(7);
        $assistant = ChatMessage::query()->where('role', 'assistant')->where('created_at', '>=', $since);

        return response()->json(['data' => [
            'actions' => [
                'awaiting_admin' => $count(AiActionRequest::AWAITING_ADMIN),
                'awaiting_confirmation' => $count(AiActionRequest::AWAITING_CONFIRMATION),
                'executed_7d' => AiActionRequest::query()->where('status', AiActionRequest::EXECUTED)->where('updated_at', '>=', $since)->count(),
                'orders_7d' => AiActionRequest::query()->where('type', 'place_order')->where('status', AiActionRequest::EXECUTED)->where('updated_at', '>=', $since)->count(),
            ],
            'kb' => [
                'documents' => KbDocument::query()->count(),
                'chunks' => KbChunk::query()->count(),
                'embedded' => KbChunk::query()->whereNotNull('embedding')->count(),
                'by_type' => KbDocument::query()->selectRaw('doc_type, count(*) as c')->groupBy('doc_type')->pluck('c', 'doc_type'),
                'synced_at' => Setting::get(KbSync::SYNCED_AT),
                'embedding_model' => $embedder->enabled() ? $embedder->model() : null,
                'embedding_provider' => $embedder->enabled() ? $embedder->provider() : null,
                'embedded_current' => $embedder->enabled() ? KbChunk::query()->where('embedding_model', $embedder->signature())->count() : 0,
                'vector_enabled' => $embedder->enabled(),
            ],
            'llm' => ['configured' => $llm->enabled(), 'provider' => config('advisor.provider'), 'model' => config('advisor.model'), 'agent_enabled' => (bool) config('ai.harness.enabled')],
            'usage_7d' => [
                'replies' => (clone $assistant)->count(),
                'agent' => (clone $assistant)->where('mode', 'agent')->count(),
                'rules' => (clone $assistant)->where('mode', 'rules')->count(),
                'guarded' => (clone $assistant)->where('guarded', true)->count(),
                'avg_latency_ms' => (int) (clone $assistant)->avg('latency_ms'),
                'tool_calls' => AiToolLog::query()->where('created_at', '>=', $since)->count(),
                'blocked' => AiToolLog::query()->where('created_at', '>=', $since)->whereIn('status', ['blocked', 'denied', 'login_required'])->count(),
            ],
            'hitl' => config('ai.hitl'),
        ]]);
    }

    public function actions(Request $r): JsonResponse
    {
        $d = $r->validate(['status' => ['nullable', 'string', 'max:40']]);
        $page = AiActionRequest::query()->with(['user', 'decider'])
            ->when($d['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->latest('id')->paginate(20);

        return response()->json([
            'data' => collect($page->items())->map(fn (AiActionRequest $a) => ActionPresenter::card($this->gate->refresh($a), admin: true)),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }

    public function approve(Request $r, AiActionRequest $action): JsonResponse
    {
        $d = $r->validate(['note' => ['nullable', 'string', 'max:500']]);
        $a = $this->gate->adminDecide($action, $r->user(), true, $d['note'] ?? null);

        return response()->json(['data' => ActionPresenter::card($a->load(['user', 'decider']), admin: true)]);
    }

    public function reject(Request $r, AiActionRequest $action): JsonResponse
    {
        $d = $r->validate(['note' => ['required', 'string', 'min:5', 'max:500']], [], ['note' => 'lý do từ chối']);
        $a = $this->gate->adminDecide($action, $r->user(), false, $d['note']);

        return response()->json(['data' => ActionPresenter::card($a->load(['user', 'decider']), admin: true)]);
    }

    public function syncKb(KbSync $sync): JsonResponse
    {
        // Chờ tối đa ~40 giây nếu Voyage trả 429 (tài khoản chưa thêm thanh toán bị giới hạn rất thấp); phần còn lại bấm đồng bộ tiếp.
        return response()->json(['data' => $sync->run(waitSeconds: (int) config('ai.kb.embedding_http_wait', 40))]);
    }

    public function toolLogs(Request $r): JsonResponse
    {
        $d = $r->validate(['tool' => ['nullable', 'string', 'max:40'], 'status' => ['nullable', 'string', 'max:16']]);
        $page = AiToolLog::query()
            ->when($d['tool'] ?? null, fn ($q, $t) => $q->where('tool', $t))
            ->when($d['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->latest('id')->paginate(30);

        return response()->json([
            'data' => collect($page->items())->map(fn (AiToolLog $l) => [
                'id' => $l->id, 'tool' => $l->tool, 'scope' => $l->scope, 'status' => $l->status, 'arguments' => $l->arguments,
                'result_summary' => $l->result_summary, 'latency_ms' => $l->latency_ms, 'user_id' => $l->user_id,
                'chat_session_id' => $l->chat_session_id, 'created_at' => $l->created_at?->toIso8601String(),
            ]),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }
}
