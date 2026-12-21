<?php

namespace App\Domain\Ai\Kb;

use App\Domain\Advisor\Llm\LlmUnavailable;
use App\Domain\Advisor\Llm\OrcaRouterClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Tạo embedding cho kho tri thức, chuẩn hóa L2. Hai nhà cung cấp:
 * - voyage (mặc định khi có VOYAGE_API_KEY): Voyage AI /v1/embeddings, phân biệt input_type document/query;
 * - orcarouter: /embeddings kiểu OpenAI qua OrcaRouter.
 * Tắt khi thiếu khóa hoặc model; lỗi thì trả null để tìm kiếm chỉ dùng BM25.
 */
class Embedder
{
    public function __construct(private readonly OrcaRouterClient $orca) {}

    public function provider(): string
    {
        $p = (string) config('ai.kb.embedding_provider', '');
        if ($p !== '') {
            return $p;
        }

        return (string) config('ai.voyage.api_key') !== '' ? 'voyage' : 'orcarouter';
    }

    public function enabled(): bool
    {
        if ($this->model() === '') {
            return false;
        }

        return $this->provider() === 'voyage' ? (string) config('ai.voyage.api_key') !== '' : $this->orca->enabled();
    }

    public function model(): string
    {
        return $this->provider() === 'voyage'
            ? (string) config('ai.voyage.model', 'voyage-4')
            : (string) config('ai.kb.embedding_model', '');
    }

    /** Tên lưu kèm vector: đổi nhà cung cấp, model hoặc số chiều thì đoạn cũ được embed lại. */
    public function signature(): string
    {
        return mb_substr($this->provider().':'.$this->model().':'.(int) config('ai.kb.embedding_dimensions'), 0, 80);
    }

    /**
     * @param  list<string>  $texts
     * @param  string  $inputType  document (lúc đồng bộ kho) hoặc query (câu hỏi của khách)
     * @return list<list<float>>|null null khi tắt hoặc lỗi
     */
    public function embed(array $texts, string $inputType = 'document'): ?array
    {
        if (! $this->enabled() || $texts === []) {
            return null;
        }
        try {
            $out = [];
            $dims = (int) config('ai.kb.embedding_dimensions') ?: null;
            foreach (array_chunk($texts, 64) as $batch) {
                $vectors = $this->provider() === 'voyage'
                    ? $this->voyage($batch, $inputType, $dims)
                    : $this->orca->embed($batch, $this->model(), $dims);
                foreach ($vectors as $v) {
                    $out[] = self::normalize($v);
                }
            }

            return $out;
        } catch (LlmUnavailable $e) {
            Log::warning('ai.embedding_failed', ['provider' => $this->provider(), 'reason' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * @param  list<string>  $batch
     * @return list<list<float>>
     *
     * @throws LlmUnavailable
     */
    private function voyage(array $batch, string $inputType, ?int $dims): array
    {
        $payload = ['model' => $this->model(), 'input' => array_values($batch), 'input_type' => $inputType === 'query' ? 'query' : 'document'];
        if ($dims) {
            $payload['output_dimension'] = $dims; // voyage-4*, voyage-3.5*, voyage-3-large: 256, 512, 1024, 2048
        }
        try {
            $res = Http::withToken((string) config('ai.voyage.api_key'))->acceptJson()
                ->timeout(20)->connectTimeout(3)
                ->post(rtrim((string) config('ai.voyage.base_url'), '/').'/embeddings', $payload);
        } catch (ConnectionException $e) {
            throw new LlmUnavailable('Không kết nối được Voyage AI: '.$e->getMessage(), 0, $e);
        }
        if (! $res->successful()) {
            throw new LlmUnavailable('Voyage AI trả HTTP '.$res->status(), $res->status());
        }
        $rows = collect((array) $res->json('data'))->sortBy('index')->values();
        if ($rows->count() !== count($batch)) {
            throw new LlmUnavailable('Số embedding Voyage trả về không khớp đầu vào.');
        }

        return $rows->map(fn ($r) => array_map('floatval', (array) ($r['embedding'] ?? [])))->all();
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
