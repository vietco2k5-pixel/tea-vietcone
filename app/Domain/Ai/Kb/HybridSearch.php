<?php

namespace App\Domain\Ai\Kb;

use Illuminate\Support\Facades\Cache;

/**
 * Tìm kiếm kết hợp: BM25 tiếng Việt + cosine vector (nếu bật embedding) → Weighted Reciprocal Rank Fusion
 * (w_bm25 / (k + hạng_bm25) + w_vec / (k + hạng_vec) + thưởng tương đồng) → mở rộng đoạn liền kề (chunk_index ± 1).
 */
class HybridSearch
{
    public const CACHE_KEY = 'ai.kb.index';

    public function __construct(private readonly Embedder $embedder, private readonly KbSync $sync) {}

    /**
     * @param  list<string>  $docTypes  lọc loại tài liệu (product, knowledge, policy); rỗng = tất cả
     * @return list<array{chunk_id: int, source_key: string, doc_type: string, source_id: ?int, title: string, heading: string, text: string, url: ?string, score: float, bm25_rank: ?int, vector_rank: ?int}>
     */
    public function search(string $query, array $docTypes = [], int $limit = 4): array
    {
        $this->sync->ensureFresh();
        $index = $this->index();
        if ($docTypes !== []) {
            $index = array_filter($index, fn ($c) => in_array($c['doc_type'], $docTypes, true));
        }
        if ($index === [] || trim($query) === '') {
            return [];
        }

        $bm = (new Bm25)->score(array_map(fn ($c) => $c['search_text'], $index), VietnameseTokenizer::tokens($query));
        $bmRank = array_flip(array_keys(array_slice($bm, 0, 30, true)));

        $vecRank = [];
        $sims = [];
        // Chưa có vector nào thì không gọi embedding cho câu hỏi (tiết kiệm lượt gọi khi nhà cung cấp giới hạn tốc độ).
        if ($this->embedder->enabled() && $this->vector(0) === null && count($this->vectors) > 1 && ($q = $this->embedder->embed([$query], 'query')) !== null) {
            foreach ($index as $id => $c) {
                if (($v = $this->vector($id)) !== null) {
                    $sims[$id] = Embedder::cosine($q[0], $v);
                }
            }
            arsort($sims);
            $vecRank = array_flip(array_keys(array_slice($sims, 0, 30, true)));
        }

        $k = (int) config('ai.kb.rrf_k', 40);
        $wb = (float) config('ai.kb.bm25_weight', 1.2);
        $wv = (float) config('ai.kb.vector_weight', 1.0);
        $fused = [];
        foreach (array_unique([...array_keys($bmRank), ...array_keys($vecRank)]) as $id) {
            $s = 0.0;
            if (isset($bmRank[$id])) {
                $s += $wb / ($k + $bmRank[$id] + 1);
            }
            if (isset($vecRank[$id])) {
                $s += $wv / ($k + $vecRank[$id] + 1);
                $s += max(0, ($sims[$id] ?? 0) - 0.5) * 0.02; // thưởng nhỏ khi rất giống
            }
            $fused[$id] = $s;
        }
        arsort($fused);

        $out = [];
        $seenDocs = [];
        foreach (array_keys($fused) as $id) {
            $c = $index[$id];
            // Mỗi tài liệu một kết quả (đoạn tốt nhất + đoạn liền kề) để LLM thấy nhiều nguồn khác nhau.
            if (isset($seenDocs[$c['source_key']])) {
                continue;
            }
            $seenDocs[$c['source_key']] = true;
            $out[] = [
                'chunk_id' => $id, 'source_key' => $c['source_key'], 'doc_type' => $c['doc_type'], 'source_id' => $c['source_id'],
                'title' => $c['title'], 'heading' => $c['heading'], 'text' => $this->withSiblings($index, $c), 'url' => $c['url'],
                'score' => round($fused[$id], 5),
                'bm25_rank' => isset($bmRank[$id]) ? $bmRank[$id] + 1 : null,
                'vector_rank' => isset($vecRank[$id]) ? $vecRank[$id] + 1 : null,
            ];
            if (count($out) >= $limit) {
                break;
            }
        }

        return $out;
    }

    /** @param array<int, array<string, mixed>> $index */
    private function withSiblings(array $index, array $c): string
    {
        $parts = [];
        foreach ([$c['chunk_index'] - 1, $c['chunk_index'], $c['chunk_index'] + 1] as $i) {
            $sib = $c['siblings'][$i] ?? null;
            if ($sib === null) {
                continue;
            }
            $sibling = $index[$sib] ?? null;
            if ($sibling) {
                $parts[] = ($sibling['heading'] !== '' ? $sibling['heading'].': ' : '').$sibling['content'];
            }
        }

        return mb_substr(implode("\n", $parts), 0, 1800);
    }

    /** @return array<int, array<string, mixed>> chunk_id => dữ liệu (không gồm embedding để tiết kiệm bộ nhớ cache) */
    private function index(): array
    {
        return Cache::remember(self::CACHE_KEY, 300, function () {
            $rows = KbChunk::query()->join('kb_documents', 'kb_documents.id', '=', 'kb_chunks.kb_document_id')
                ->orderBy('kb_chunks.id')
                ->get(['kb_chunks.id', 'kb_chunks.kb_document_id', 'kb_chunks.chunk_index', 'kb_chunks.heading', 'kb_chunks.content', 'kb_chunks.search_text',
                    'kb_documents.source_key', 'kb_documents.doc_type', 'kb_documents.source_id', 'kb_documents.title', 'kb_documents.meta']);
            $siblings = [];
            foreach ($rows as $r) {
                $siblings[$r->kb_document_id][$r->chunk_index] = $r->id;
            }
            $index = [];
            foreach ($rows as $r) {
                $meta = is_string($r->meta) ? json_decode($r->meta, true) : (array) $r->meta;
                $index[$r->id] = [
                    'source_key' => $r->source_key, 'doc_type' => $r->doc_type, 'source_id' => $r->source_id !== null ? (int) $r->source_id : null,
                    'title' => $r->title, 'heading' => $r->heading, 'content' => $r->content, 'search_text' => $r->search_text,
                    'chunk_index' => (int) $r->chunk_index, 'url' => $meta['url'] ?? null, 'siblings' => $siblings[$r->kb_document_id],
                ];
            }

            return $index;
        });
    }

    /** @var array<int, list<float>|null> */
    private array $vectors = [];

    /** @return list<float>|null */
    private function vector(int $chunkId): ?array
    {
        if ($this->vectors === []) {
            $this->vectors = KbChunk::query()->whereNotNull('embedding')->where('embedding_model', $this->embedder->signature())
                ->pluck('embedding', 'id')->map(fn ($e) => array_map('floatval', (array) json_decode($e, true)))->all() + [0 => null];
        }

        return $this->vectors[$chunkId] ?? null;
    }
}
