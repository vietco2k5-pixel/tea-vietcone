<?php

namespace App\Domain\Ai\Harness;

use App\Domain\Advisor\Llm\LlmUnavailable;
use App\Domain\Advisor\Llm\OrcaRouterClient;
use App\Domain\Advisor\Llm\PiiScrubber;
use Illuminate\Support\Facades\Log;

/**
 * Vòng lặp agent gọi công cụ (native function calling kiểu OpenAI qua OrcaRouter):
 * LLM chọn công cụ → ToolRegistry kiểm quyền, chạy, ghi log → trả kết quả cho LLM → … → lời cuối qua AnswerGuard.
 * Giới hạn số vòng và tổng thời gian. Lỗi LLM ở vòng đầu ném LlmUnavailable để lớp trên chuyển sang chế độ luật;
 * lỗi ở vòng sau thì dựng lời từ tóm tắt của các công cụ đã chạy.
 */
class AgentHarness
{
    public function __construct(
        private readonly OrcaRouterClient $llm,
        private readonly ToolRegistry $tools,
        private readonly AnswerGuard $guard,
    ) {}

    public function enabled(): bool
    {
        return (bool) config('ai.harness.enabled', true) && $this->llm->enabled();
    }

    /**
     * @param  list<array{role: string, content: string}>  $history  các lượt trước (cũ → mới), chưa gồm câu hiện tại
     *
     * @throws LlmUnavailable
     */
    public function run(string $text, array $history, ToolContext $ctx, ?string $anchor = null): HarnessOutcome
    {
        $deadline = microtime(true) + (int) config('ai.harness.timeout', 25);
        $messages = [['role' => 'system', 'content' => SystemPrompt::build($ctx, $anchor)]];
        foreach ($history as $h) {
            $messages[] = ['role' => $h['role'], 'content' => $h['role'] === 'user' ? '<khach>'.PiiScrubber::scrub($h['content']).'</khach>' : $h['content']];
        }
        $messages[] = ['role' => 'user', 'content' => '<khach>'.PiiScrubber::scrub($text).'</khach>'];

        $evidence = [$text, ...array_map(fn ($h) => $h['content'], $history)];
        $results = [];
        $trace = [];
        $final = null;
        $maxSteps = max(1, (int) config('ai.harness.max_steps', 4));

        for ($step = 0; $step < $maxSteps; $step++) {
            $remaining = (int) floor($deadline - microtime(true));
            if ($remaining < 3) {
                break;
            }
            try {
                $msg = $this->llm->completion([
                    'messages' => $messages,
                    'tools' => $this->tools->definitions(),
                    'tool_choice' => 'auto',
                    'temperature' => (float) config('ai.harness.temperature', 0.2),
                ], min($remaining, 20));
            } catch (LlmUnavailable $e) {
                if ($step === 0) {
                    throw $e;
                }
                Log::info('ai.harness_llm_failed', ['step' => $step, 'reason' => $e->getMessage()]);
                break;
            }

            $calls = array_slice(array_values(array_filter((array) ($msg['tool_calls'] ?? []), fn ($c) => is_array($c) && isset($c['function']['name']))), 0, 4);
            if ($calls === []) {
                $final = is_string($msg['content'] ?? null) ? trim($msg['content']) : '';
                // Model yếu đôi khi chép lại ghi chú nội bộ từ lịch sử: bỏ đi trước khi trả cho khách.
                $final = trim((string) preg_replace('/\[Thẻ sản phẩm đã hiện:[^\]]*\]|variant_id\s*=\s*\d+/u', '', $final));
                break;
            }

            $messages[] = ['role' => 'assistant', 'content' => $msg['content'] ?? null, 'tool_calls' => array_map(fn ($c, $i) => [
                'id' => (string) ($c['id'] ?? "call_{$step}_{$i}"), 'type' => 'function',
                'function' => ['name' => $c['function']['name'], 'arguments' => is_string($c['function']['arguments'] ?? null) ? $c['function']['arguments'] : json_encode($c['function']['arguments'] ?? new \stdClass)],
            ], $calls, array_keys($calls))]
                // Model suy luận cần nhận lại phần suy luận của lượt gọi công cụ (OpenRouter: reasoning_details, DeepSeek: reasoning_content).
                + array_intersect_key($msg, array_flip(['reasoning_details', 'reasoning_content']));
            foreach ($calls as $i => $c) {
                $r = $this->tools->call($c['function']['name'], $c['function']['arguments'] ?? null, $ctx);
                $results[] = $r;
                $trace[] = ['tool' => $c['function']['name'], 'status' => $r->status];
                $json = json_encode($r->data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $evidence[] = $json;
                $messages[] = ['role' => 'tool', 'tool_call_id' => (string) ($c['id'] ?? "call_{$step}_{$i}"), 'content' => mb_substr($json, 0, 6000)];
            }
        }

        // Hết vòng mà chưa có lời cuối: xin LLM tổng kết không gọi thêm công cụ.
        if ($final === null && $results !== [] && $deadline - microtime(true) >= 3) {
            try {
                $msg = $this->llm->completion(['messages' => [...$messages, ['role' => 'system', 'content' => 'Hãy trả lời khách ngay bằng dữ liệu đã có, không gọi thêm công cụ.']],
                    'tools' => $this->tools->definitions(), 'tool_choice' => 'none', 'temperature' => 0.2], (int) min(15, $deadline - microtime(true)));
                $final = is_string($msg['content'] ?? null) ? trim($msg['content']) : null;
            } catch (LlmUnavailable) {
                $final = null;
            }
        }

        $cards = [];
        $products = [];
        $sources = [];
        foreach ($results as $r) {
            array_push($cards, ...$r->cards);
            foreach ($r->products as $id => $reasons) {
                $products[$id] ??= $reasons;
            }
            array_push($sources, ...$r->sources);
        }
        // Thẻ thêm vào giỏ đã có ảnh sản phẩm: không lặp thẻ sản phẩm đó.
        foreach ($cards as $c) {
            if (($c['type'] ?? '') === 'cart_add' && isset($c['product']['variant_id'])) {
                unset($products[$c['product']['variant_id']]);
            }
        }
        $products = array_slice($products, 0, 4, true);
        $sources = array_values(array_unique($sources, SORT_REGULAR));

        $guarded = false;
        if ($final === null || ! $this->guard->accept($final, $evidence)) {
            $guarded = $final !== null;
            $final = $this->fallbackText($results);
        }

        return new HarnessOutcome($final, $cards, $products, array_slice($sources, 0, 3), $trace, $guarded);
    }

    /** @param list<ToolResult> $results */
    private function fallbackText(array $results): string
    {
        $parts = array_values(array_unique(array_filter(array_map(fn (ToolResult $r) => trim($r->summary), $results))));

        return $parts !== []
            ? implode("\n\n", array_slice($parts, -3))
            : 'Mình chưa trả lời chắc chắn được câu này. Bạn hỏi lại cụ thể hơn, hoặc liên hệ cửa hàng để được hỗ trợ nhé.';
    }
}
