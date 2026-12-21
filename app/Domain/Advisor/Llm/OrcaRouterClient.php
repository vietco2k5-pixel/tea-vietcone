<?php

namespace App\Domain\Advisor\Llm;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Gọi LLM tương thích OpenAI (DeepSeek, OpenRouter hoặc OrcaRouter, theo config advisor.provider) qua chat/completions. Gặp 429 thì chuyển sang model dự phòng (OPENROUTER_|ORCAROUTER_FALLBACK_MODELS). */
class OrcaRouterClient implements LlmClient
{
    public function enabled(): bool
    {
        return (string) config('advisor.api_key') !== '';
    }

    public function chat(array $messages, bool $json = false): string
    {
        if (! $this->enabled()) {
            throw new LlmUnavailable('Chưa cấu hình khóa LLM (OPENROUTER_API_KEY hoặc ORCAROUTER_API_KEY).');
        }
        $payload = ['messages' => $messages, 'temperature' => 0.2];
        if ($json) {
            $payload['response_format'] = ['type' => 'json_object'];
        }
        try {
            $msg = $this->completion($payload);
        } catch (LlmUnavailable $e) {
            if (! ($json && $e->getCode() === 400)) {
                throw $e;
            }
            unset($payload['response_format']); // model không nhận response_format
            $msg = $this->completion($payload);
        }
        $content = $msg['content'] ?? null;
        if (! is_string($content) || trim($content) === '') {
            throw new LlmUnavailable($this->label().' trả nội dung rỗng.');
        }

        return trim($content);
    }

    /**
     * Gọi chat/completions có công cụ (tool calling). Trả message của lựa chọn đầu tiên (content, tool_calls).
     *
     * @param  array<string, mixed>  $payload  messages, tools, ... (model được điền sẵn nếu thiếu)
     * @return array<string, mixed>
     *
     * @throws LlmUnavailable
     */
    public function completion(array $payload, ?int $timeout = null): array
    {
        if (! $this->enabled()) {
            throw new LlmUnavailable('Chưa cấu hình khóa LLM (OPENROUTER_API_KEY hoặc ORCAROUTER_API_KEY).');
        }
        $started = microtime(true);
        $budget = max(1, $timeout ?? (int) config('advisor.timeout', 8));
        $last = null;
        foreach ($this->models($payload['model'] ?? null) as $model) {
            if (Cache::has(self::cooldownKey($model))) {
                $last ??= "{$this->label()}: model {$model} đang bị giới hạn tốc độ";

                continue;
            }
            $left = (int) floor($budget - (microtime(true) - $started));
            if ($left < 2) {
                break;
            }
            $res = $this->send(['model' => $model] + $payload + (array) config('advisor.extra', []), '/chat/completions', $left);
            if ($res->status() === 429) {
                // Model miễn phí bị giới hạn: tạm bỏ qua model này theo Retry-After rồi thử model dự phòng.
                $after = $res->header('Retry-After');
                $wait = max(5, min(300, is_numeric($after) ? (int) ceil((float) $after) : 30));
                Cache::put(self::cooldownKey($model), true, $wait);
                $last = "{$this->label()} trả HTTP 429 ({$model}): ".self::errorText($res);
                Log::info('ai.llm_rate_limited', ['model' => $model, 'retry_after' => $wait, 'error' => self::errorText($res)]);

                continue;
            }
            if (! $res->successful()) {
                throw new LlmUnavailable("{$this->label()} trả HTTP {$res->status()} ({$model}): ".self::errorText($res), $res->status());
            }
            break;
        }
        if (! isset($res) || ! $res->successful()) {
            throw new LlmUnavailable($last ?? $this->label().' không trả lời kịp.', 429);
        }
        $msg = $res->json('choices.0.message');
        if (! is_array($msg)) {
            throw new LlmUnavailable($this->label().' trả phản hồi không có message.');
        }

        return $msg;
    }

    /**
     * Tạo embedding (OpenAI /embeddings). Trả vector theo đúng thứ tự đầu vào.
     *
     * @param  list<string>  $inputs
     * @return list<list<float>>
     *
     * @throws LlmUnavailable
     */
    public function embed(array $inputs, string $model, ?int $dimensions = null): array
    {
        if (! $this->enabled()) {
            throw new LlmUnavailable('Chưa cấu hình khóa LLM (OPENROUTER_API_KEY hoặc ORCAROUTER_API_KEY).');
        }
        $payload = ['model' => $model, 'input' => array_values($inputs)];
        if ($dimensions) {
            $payload['dimensions'] = $dimensions;
        }
        $res = $this->send($payload, '/embeddings', 20);
        if ($res->status() === 400 && $dimensions) { // model không nhận "dimensions"
            unset($payload['dimensions']);
            $res = $this->send($payload, '/embeddings', 20);
        }
        if (! $res->successful()) {
            throw new LlmUnavailable($this->label().' embeddings trả HTTP '.$res->status(), $res->status());
        }
        $rows = collect((array) $res->json('data'))->sortBy('index')->values();
        if ($rows->count() !== count($inputs)) {
            throw new LlmUnavailable('Số embedding trả về không khớp đầu vào.');
        }

        return $rows->map(fn ($r) => array_map('floatval', (array) ($r['embedding'] ?? [])))->all();
    }

    /** @param array<string, mixed> $payload */
    /**
     * Model chính rồi tới các model dự phòng (OPENROUTER_|ORCAROUTER_FALLBACK_MODELS), không trùng.
     *
     * @return list<string>
     */
    private function models(?string $primary): array
    {
        $fallback = array_map('trim', explode(',', (string) config('advisor.fallback_models', '')));

        return array_values(array_unique(array_filter([$primary ?? (string) config('advisor.model'), ...$fallback], fn ($m) => $m !== '')));
    }

    private function label(): string
    {
        return match (config('advisor.provider')) {
            'deepseek' => 'DeepSeek',
            'openrouter' => 'OpenRouter',
            default => 'OrcaRouter',
        };
    }

    private static function cooldownKey(string $model): string
    {
        return 'llm.cooldown.'.md5($model);
    }

    private static function errorText(Response $res): string
    {
        $e = $res->json('error.message') ?? $res->json('message') ?? $res->json('detail') ?? $res->body();

        return mb_substr(is_string($e) ? $e : json_encode($e), 0, 200);
    }

    private function send(array $payload, string $path = '/chat/completions', ?int $timeout = null): Response
    {
        try {
            $headers = config('advisor.provider') === 'openrouter'
                ? array_filter(['HTTP-Referer' => (string) config('advisor.app_url'), 'X-Title' => (string) config('advisor.app_name')])
                : [];

            return Http::withToken((string) config('advisor.api_key'))
                ->withHeaders($headers)
                ->acceptJson()
                ->timeout(max(1, $timeout ?? (int) config('advisor.timeout', 8)))
                ->connectTimeout(3)
                ->post(config('advisor.base_url').$path, $payload);
        } catch (ConnectionException $e) {
            throw new LlmUnavailable('Không kết nối được '.$this->label().': '.$e->getMessage(), 0, $e);
        }
    }
}
