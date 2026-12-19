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

    /** @param array<string, mixed> $payload */
    private function send(array $payload): Response
    {
        try {
            return Http::withToken((string) config('advisor.api_key'))
                ->acceptJson()
                ->timeout(max(1, (int) config('advisor.timeout', 8)))
                ->connectTimeout(3)
                ->post(config('advisor.base_url').'/chat/completions', $payload);
        } catch (ConnectionException $e) {
            throw new LlmUnavailable('Không kết nối được OrcaRouter: '.$e->getMessage(), 0, $e);
        }
    }
}
