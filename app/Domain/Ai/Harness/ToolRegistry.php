<?php

namespace App\Domain\Ai\Harness;

use App\Domain\Ai\AiToolLog;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/** Danh sách công cụ, chặn công cụ cần đăng nhập với khách vãng lai, chạy và ghi nhật ký kiểm toán. */
class ToolRegistry
{
    /** @var array<string, Tool> */
    private array $tools = [];

    public function __construct(
        Tools\SearchKnowledge $searchKnowledge,
        Tools\SearchProducts $searchProducts,
        Tools\ProductDetail $productDetail,
        Tools\QuoteShipping $quoteShipping,
        Tools\SuggestAddToCart $suggestAddToCart,
        Tools\ViewCart $viewCart,
        Tools\MyOrders $myOrders,
        Tools\ProposeOrder $proposeOrder,
        Tools\ProposeCancelOrder $proposeCancel,
    ) {
        foreach (func_get_args() as $t) {
            $this->tools[$t->name()] = $t;
        }
    }

    /** @return array<string, Tool> */
    public function all(): array
    {
        return $this->tools;
    }

    /** Định nghĩa công cụ theo định dạng OpenAI tools. @return list<array<string, mixed>> */
    public function definitions(): array
    {
        return array_values(array_map(fn (Tool $t) => ['type' => 'function', 'function' => [
            'name' => $t->name(),
            'description' => $t->description().($t->requiresLogin() ? ' (Cần khách đăng nhập.)' : ''),
            'parameters' => $t->parameters(),
        ]], $this->tools));
    }

    /** @param array<string, mixed>|string|null $args */
    public function call(string $name, array|string|null $args, ToolContext $ctx): ToolResult
    {
        $started = microtime(true);
        $tool = $this->tools[$name] ?? null;
        if (is_string($args)) {
            $decoded = json_decode($args === '' ? '{}' : $args, true);
            $args = is_array($decoded) ? $decoded : null;
        }
        $args ??= [];

        if (! $tool) {
            $result = ToolResult::error("Không có công cụ {$name}.");
        } elseif ($tool->requiresLogin() && $ctx->guest()) {
            $result = ToolResult::loginRequired();
        } else {
            try {
                $result = $tool->run($args, $ctx);
            } catch (ValidationException $e) {
                $result = ToolResult::denied(collect($e->errors())->flatten()->first() ?? 'Tham số không hợp lệ.', 'invalid');
            } catch (\Throwable $e) {
                Log::warning('ai.tool_failed', ['tool' => $name, 'error' => $e->getMessage()]);
                report($e);
                $result = ToolResult::error('Công cụ tạm thời lỗi, chưa lấy được dữ liệu.');
            }
        }

        AiToolLog::query()->create([
            'chat_session_id' => $ctx->session?->id,
            'user_id' => $ctx->user?->id,
            'tool' => mb_substr($name, 0, 40),
            'scope' => $tool?->scope() ?? 'unknown',
            'arguments' => $args,
            'status' => $result->status,
            'result_summary' => mb_substr($result->summary, 0, 500),
            'latency_ms' => (int) round((microtime(true) - $started) * 1000),
        ]);

        return $result;
    }
}
