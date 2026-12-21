<?php

namespace App\Domain\Ai\Kb;

use App\Domain\Advisor\Llm\LlmUnavailable;
use App\Domain\Advisor\Llm\OrcaRouterClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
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

    public const COOLDOWN_KEY = 'ai.embedding.cooldown_until';

    /**
     * Embed một lượt (dùng cho câu hỏi của khách). Đang bị nhà cung cấp giới hạn tốc độ thì bỏ qua ngay.
     *
     * @param  list<string>  $texts
     * @param  string  $inputType  document (lúc đồng bộ kho) hoặc query (câu hỏi của khách)
     * @return list<list<float>>|null null khi tắt, đang tạm nghỉ do 429 hoặc lỗi
     */
    public function embed(array $texts, string $inputType = 'document'): ?array
    {
        if (! $this->enabled() || $texts === [] || $this->coolingDown() > 0) {
            return null;
        }
        $out = [];
        $r = $this->embedBatches($texts, $inputType, function (array $vectors) use (&$out) {
            array_push($out, ...$vectors);
        }, waitSeconds: 0);

        return $r['error'] === null ? $out : null;
    }

    /**
     * Embed theo từng lô (giới hạn số token ước tính mỗi lô), gọi $onBatch ngay khi có kết quả để lưu dần.
     * Gặp 429 thì chờ theo Retry-After nếu còn trong $waitSeconds, không thì dừng và ghi thời điểm được gọi lại.
     *
     * @param  list<string>  $texts
     * @param  callable(list<list<float>>, int): void  $onBatch  nhận vector của lô và vị trí bắt đầu trong $texts
     * @return array{done: int, error: ?string, retry_after: ?int}
     */
    public function embedBatches(array $texts, string $inputType, callable $onBatch, int $waitSeconds = 40): array
    {
        $done = 0;
        if (! $this->enabled() || $texts === []) {
            return ['done' => 0, 'error' => null, 'retry_after' => null];
        }
        $deadline = microtime(true) + $waitSeconds;
        $dims = (int) config('ai.kb.embedding_dimensions') ?: null;
        foreach ($this->batches($texts) as $batch) {
            while (true) {
                try {
                    $vectors = $this->provider() === 'voyage'
                        ? $this->voyage($batch, $inputType, $dims)
                        : $this->orca->embed($batch, $this->model(), $dims);
                    break;
                } catch (LlmUnavailable $e) {
                    $retry = $e->getCode() === 429 ? $this->retryAfter($e) : null;
                    if ($retry !== null && microtime(true) + $retry <= $deadline) {
                        sleep($retry);

                        continue;
                    }
                    if ($retry !== null) {
                        Cache::put(self::COOLDOWN_KEY, time() + $retry, $retry);
                    }
                    Log::warning('ai.embedding_failed', ['provider' => $this->provider(), 'reason' => $e->getMessage(), 'done' => $done]);

                    return ['done' => $done, 'error' => $e->getMessage(), 'retry_after' => $retry];
                }
            }
            $onBatch(array_map(fn ($v) => self::normalize($v), $vectors), $done);
            $done += count($batch);
        }

        return ['done' => $done, 'error' => null, 'retry_after' => null];
    }

    /** Số giây còn phải chờ trước khi gọi lại nhà cung cấp (sau lỗi 429). */
    public function coolingDown(): int
    {
        return max(0, (int) Cache::get(self::COOLDOWN_KEY, 0) - time());
    }

    /**
     * Chia lô theo số token ước tính (tiếng Việt ~2,5 ký tự/token) để không vượt hạn mức token mỗi phút
     * của tài khoản Voyage chưa thêm phương thức thanh toán.
     *
     * @param  list<string>  $texts
     * @return list<list<string>>
     */
    private function batches(array $texts): array
    {
        $budget = max(500, (int) config('ai.kb.embedding_batch_tokens', 8000));
        $out = [];
        $cur = [];
        $tokens = 0;
        foreach (array_values($texts) as $t) {
            $n = (int) ceil(mb_strlen($t) / 2.5);
            if ($cur !== [] && ($tokens + $n > $budget || count($cur) >= 128)) {
                $out[] = $cur;
                $cur = [];
                $tokens = 0;
            }
            $cur[] = $t;
            $tokens += $n;
        }
        if ($cur !== []) {
            $out[] = $cur;
        }

        return $out;
    }

    private function retryAfter(LlmUnavailable $e): int
    {
        $s = $e instanceof EmbeddingRateLimited ? $e->retryAfter : null;

        return max(1, min(120, $s ?? (int) config('ai.kb.embedding_retry_seconds', 21)));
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
        if ($res->status() === 429) {
            $after = $res->header('Retry-After');
            throw new EmbeddingRateLimited('Voyage AI giới hạn tốc độ (HTTP 429)', is_numeric($after) ? (int) ceil((float) $after) : null);
        }
        if (! $res->successful()) {
            throw new LlmUnavailable('Voyage AI trả HTTP '.$res->status().': '.mb_substr((string) $res->json('detail', ''), 0, 200), $res->status());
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
