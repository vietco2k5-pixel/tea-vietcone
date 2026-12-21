<?php

namespace App\Domain\Ai\Kb;

use App\Domain\Advisor\Llm\LlmUnavailable;
use App\Domain\Advisor\Llm\OrcaRouterClient;
use Illuminate\Support\Facades\Log;

/** Embedding qua OrcaRouter, chuẩn hóa L2. Tắt khi chưa đặt AI_EMBEDDING_MODEL hoặc chưa có khóa OrcaRouter. */
class Embedder
{
    public function __construct(private readonly OrcaRouterClient $client) {}

    public function enabled(): bool
    {
        return $this->model() !== '' && $this->client->enabled();
    }

    public function model(): string
    {
        return (string) config('ai.kb.embedding_model', '');
    }

    /**
     * @param  list<string>  $texts
     * @return list<list<float>>|null null khi tắt hoặc lỗi (khi đó chỉ dùng BM25)
     */
    public function embed(array $texts): ?array
    {
        if (! $this->enabled() || $texts === []) {
            return null;
        }
        try {
            $out = [];
            foreach (array_chunk($texts, 64) as $batch) {
                foreach ($this->client->embed($batch, $this->model(), (int) config('ai.kb.embedding_dimensions') ?: null) as $v) {
                    $out[] = self::normalize($v);
                }
            }

            return $out;
        } catch (LlmUnavailable $e) {
            Log::warning('ai.embedding_failed', ['reason' => $e->getMessage()]);

            return null;
        }
    }

    /** @param list<float> $v @return list<float> */
    public static function normalize(array $v): array
    {
        $norm = sqrt(array_sum(array_map(fn ($x) => $x * $x, $v)));

        return $norm > 0 ? array_map(fn ($x) => round($x / $norm, 6), $v) : $v;
    }

    /** Cosine của hai vector đã chuẩn hóa = tích vô hướng. */
    public static function cosine(array $a, array $b): float
    {
        $n = min(count($a), count($b));
        $s = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $s += $a[$i] * $b[$i];
        }

        return $s;
    }
}
