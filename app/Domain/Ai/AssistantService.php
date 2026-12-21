<?php

namespace App\Domain\Ai;

use App\Domain\Advisor\AdvisorReply;
use App\Domain\Advisor\AdvisorService;
use App\Domain\Advisor\ChatSession;
use App\Domain\Advisor\Criteria;
use App\Domain\Advisor\Intent;
use App\Domain\Advisor\Llm\LlmUnavailable;
use App\Domain\Advisor\RuleExtractor;
use App\Domain\Advisor\SafetyGuard;
use App\Domain\Ai\Guardrails\PromptShield;
use App\Domain\Ai\Harness\AgentHarness;
use App\Domain\Ai\Harness\ToolContext;
use App\Domain\Ai\Harness\ToolRegistry;
use App\Models\User;
use App\Support\VietnameseText;
use Illuminate\Support\Facades\Log;

/**
 * Điểm vào trợ lý: chặn an toàn → chống prompt injection → agent gọi công cụ (nếu có OrcaRouter)
 * → dự phòng chế độ luật (trợ lý chọn chè cũ + định tuyến tra đơn/chính sách qua chính các công cụ đó).
 */
class AssistantService
{
    private const ORDER_LOOKUP = '/\b(don (hang )?(cua )?(toi|minh|em)|tra (cuu )?don|kiem tra don|don (hang )?(den|toi) dau|ma don|trang thai don|don [a-z0-9]{4,})\b/';

    private const POLICY = '/\b(doi tra|tra hang|hoan tien|huy don|thanh toan|chuyen khoan|sepay|cod|bao mat|chinh sach|giao hang|van chuyen|phi ship)\b/';

    public function __construct(
        private readonly SafetyGuard $safety,
        private readonly AgentHarness $harness,
        private readonly ToolRegistry $tools,
        private readonly AdvisorService $advisor,
        private readonly RuleExtractor $rules,
    ) {}

    /** @param list<array{role: string, content: string}> $history */
    public function respond(string $text, Criteria $previous, ?User $u, ?ChatSession $session = null, array $history = [], ?string $anchor = null): AdvisorReply
    {
        $agent = $this->harness->enabled();
        $ctx = new ToolContext($u, $session);

        $canned = $this->safety->check($text);
        if ($canned && ($canned->guarded || ! $agent)) {
            return $canned->withCriteria($previous);
        }
        if ($code = PromptShield::violation($text)) {
            AiToolLog::query()->create(['chat_session_id' => $session?->id, 'user_id' => $u?->id, 'tool' => 'prompt_shield', 'scope' => 'guard',
                'arguments' => ['text' => mb_substr($text, 0, 300)], 'status' => 'blocked', 'result_summary' => $code, 'latency_ms' => 0]);

            return new AdvisorReply(PromptShield::refusal(), Intent::Other, $previous, guarded: true);
        }
        $clean = PromptShield::sanitize($text);
        $extracted = $this->rules->extract($clean);
        $criteria = $previous->merge($extracted['criteria']);

        if ($agent) {
            try {
                $out = $this->harness->run($clean, $history, $ctx, $anchor);

                return new AdvisorReply($out->text, $extracted['intent'], $criteria, mode: 'agent', guarded: $out->guarded,
                    cards: $out->cards, productReasons: $out->products, sources: $out->sources, trace: $out->trace);
            } catch (LlmUnavailable $e) {
                Log::info('ai.harness_fallback', ['reason' => $e->getMessage()]);
            }
        }

        return $this->ruleRoute($clean, $previous, $u, $ctx);
    }

    /** Chế độ luật: tra đơn và hỏi chính sách dùng chính các công cụ của agent; còn lại dùng trợ lý chọn chè. */
    private function ruleRoute(string $text, Criteria $previous, ?User $u, ToolContext $ctx): AdvisorReply
    {
        $t = VietnameseText::ascii($text);
        if (preg_match(self::ORDER_LOOKUP, $t)) {
            preg_match('/\b([A-Z0-9]{2,}-?[A-Z0-9]{4,})\b/', strtoupper($text), $m);
            $r = $this->tools->call('my_orders', isset($m[1]) && preg_match('/\d/', $m[1]) ? ['order_code' => $m[1]] : [], $ctx);

            return new AdvisorReply($r->summary, Intent::Other, $previous, cards: $r->cards, trace: [['tool' => 'my_orders', 'status' => $r->status]]);
        }
        $reply = $this->advisor->respond($text, $previous, $u);
        if ($reply->intent === Intent::Policy && ! $reply->guarded && preg_match(self::POLICY, $t)) {
            $r = $this->tools->call('search_knowledge', ['query' => $text, 'topic' => 'policy'], $ctx);
            if ($r->status === 'ok' && $r->sources !== []) {
                return new AdvisorReply($r->summary, Intent::Policy, $reply->criteria, mode: 'rules', sources: $r->sources,
                    trace: [['tool' => 'search_knowledge', 'status' => $r->status]]);
            }
        }

        return $reply;
    }
}
