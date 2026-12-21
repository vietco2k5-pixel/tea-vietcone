<?php

namespace App\Domain\Advisor\Llm;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/** Gọi OrcaRouter qua API chat/completions kiểu OpenAI. Không thử lại, trừ một lần khi máy chủ không nhận response_format. */
class OrcaRouterClient implements LlmClient
{
    public function enabled(): bool
    {
        return (string) config('advisor.api_key') !== '';
    }

    public function chat(array $messages, bool $json = false): string
    {
        if (! $this->enabled()) {
            throw new LlmUnavailable('Chưa cấu hình ORCAROUTER_API_KEY.');
        }
        $payload = ['model' => config('advisor.model'), 'messages' => $messages, 'temperature' => 0.2];
        if ($json) {
            $payload['response_format'] = ['type' => 'json_object'];
        }

        $res = $this->send($payload);
        if ($json && $res->status() === 400) {
            unset($payload['response_format']);
            $res = $this->send($payload);
        }
        if (! $res->successful()) {
            throw new LlmUnavailable('OrcaRouter trả HTTP '.$res->status());
        }
        $content = $res->json('choices.0.message.content');
        if (! is_string($content) || trim($content) === '') {
            throw new LlmUnavailable('OrcaRouter trả nội dung rỗng.');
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
            throw new LlmUnavailable('Chưa cấu hình ORCAROUTER_API_KEY.');
        }
        $payload['model'] ??= config('advisor.model');
        $res = $this->send($payload, '/chat/completions', $timeout);
        if (! $res->successful()) {
            throw new LlmUnavailable('OrcaRouter trả HTTP '.$res->status(), $res->status());
        }
        $msg = $res->json('choices.0.message');
        if (! is_array($msg)) {
            throw new LlmUnavailable('OrcaRouter trả phản hồi không có message.');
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
            throw new LlmUnavailable('Chưa cấu hình ORCAROUTER_API_KEY.');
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
            throw new LlmUnavailable('OrcaRouter embeddings trả HTTP '.$res->status(), $res->status());
        }
        $rows = collect((array) $res->json('data'))->sortBy('index')->values();
        if ($rows->count() !== count($inputs)) {
            throw new LlmUnavailable('Số embedding trả về không khớp đầu vào.');
        }

        return $rows->map(fn ($r) => array_map('floatval', (array) ($r['embedding'] ?? [])))->all();
    }

    /** @param array<string, mixed> $payload */
    private function send(array $payload, string $path = '/chat/completions', ?int $timeout = null): Response
    {
        try {
            return Http::withToken((string) config('advisor.api_key'))
                ->acceptJson()
                ->timeout(max(1, $timeout ?? (int) config('advisor.timeout', 8)))
                ->connectTimeout(3)
                ->post(config('advisor.base_url').$path, $payload);
        } catch (ConnectionException $e) {
            throw new LlmUnavailable('Không kết nối được OrcaRouter: '.$e->getMessage(), 0, $e);
        }
    }
}
