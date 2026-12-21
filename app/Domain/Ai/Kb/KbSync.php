<?php

namespace App\Domain\Ai\Kb;

use App\Domain\Settings\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Đồng bộ kho tri thức kiểu delta: tài liệu và đoạn có hash không đổi thì giữ nguyên ngữ cảnh và embedding
 * (không tốn lại quota LLM/embedding); tài liệu nguồn đã mất (sản phẩm ngừng bán…) bị xóa khỏi kho.
 */
class KbSync
{
    public const SYNCED_AT = 'ai.kb_synced_at';

    public function __construct(
        private readonly KbCatalog $catalog,
        private readonly Contextualizer $contextualizer,
        private readonly Embedder $embedder,
    ) {}

    /**
     * @param  int  $waitSeconds  thời gian tối đa được chờ khi nhà cung cấp embedding trả 429 (CLI có thể chờ lâu)
     * @return array{documents: int, chunks: int, changed: int, removed: int, embedded: int, embedding_model: ?string, embedding_pending: int, embedding_error: ?string, retry_after: ?int}
     */
    public function run(bool $embed = true, int $waitSeconds = 0): array
    {
        $docs = $this->catalog->documents();
        $max = (int) config('ai.kb.chunk_chars', 900);
        $changed = 0;
        $keys = [];

        foreach ($docs as $d) {
            $keys[] = $d['source_key'];
            $hash = hash('sha256', $d['title']."\n".$d['content']);
            $doc = KbDocument::query()->firstOrNew(['source_key' => $d['source_key']]);
            $same = $doc->exists && $doc->content_hash === $hash;
            $doc->fill([
                'doc_type' => $d['doc_type'], 'source_id' => $d['source_id'], 'title' => mb_substr($d['title'], 0, 200),
                'content' => $d['content'], 'content_hash' => $hash, 'meta' => $d['meta'],
            ])->save();
            if ($same && $doc->chunks()->exists()) {
                continue;
            }
            $changed++;
            $this->rechunk($doc, $max);
        }

        $removed = KbDocument::query()->whereNotIn('source_key', $keys)->count();
        KbDocument::query()->whereNotIn('source_key', $keys)->get()->each->delete();

        $emb = $embed ? $this->embedMissing($waitSeconds) : ['done' => 0, 'error' => null, 'retry_after' => null];
        Setting::put(self::SYNCED_AT, now()->toIso8601String());
        Cache::forget(HybridSearch::CACHE_KEY);

        return [
            'documents' => KbDocument::query()->count(), 'chunks' => KbChunk::query()->count(),
            'changed' => $changed, 'removed' => $removed, 'embedded' => $emb['done'],
            'embedding_model' => $this->embedder->enabled() ? $this->embedder->signature() : null,
            'embedding_pending' => $this->embedder->enabled() ? KbChunk::query()->where(fn ($q) => $q->whereNull('embedding_model')->orWhere('embedding_model', '!=', $this->embedder->signature()))->count() : 0,
            'embedding_error' => $emb['error'], 'retry_after' => $emb['retry_after'],
        ];
    }

    /** Đồng bộ khi kho trống hoặc lần đồng bộ trước quá cũ. Lỗi thì ghi log, không làm hỏng lượt chat. */
    public function ensureFresh(): void
    {
        $minutes = (int) config('ai.kb.auto_sync_minutes', 60);
        $last = Setting::get(self::SYNCED_AT);
        $stale = $last === null || ($minutes > 0 && now()->diffInMinutes($last, true) >= $minutes);
        if (! $stale && KbChunk::query()->exists()) {
            return;
        }
        try {
            Cache::lock('ai-kb-sync', 60)->get(fn () => $this->run(embed: true));
        } catch (\Throwable $e) {
            Log::warning('ai.kb_sync_failed', ['reason' => $e->getMessage()]);
        }
    }

    private function rechunk(KbDocument $doc, int $max): void
    {
        $old = $doc->chunks()->get()->keyBy('content_hash');
        $rows = [];
        foreach (Chunker::split($doc->content, $max) as $i => $c) {
            $hash = hash('sha256', $doc->title."\n".$c['heading']."\n".$c['content']);
            $prev = $old->get($hash);
            $context = $prev?->context ?? $this->contextualizer->contextualize($doc, $c['heading'], $c['content']);
            $rows[] = [
                'kb_document_id' => $doc->id, 'chunk_index' => $i, 'heading' => mb_substr($c['heading'], 0, 200),
                'content' => $c['content'], 'context' => $context,
                // Tiêu đề và tên mục lặp 2 lần: trọng số gấp đôi trong BM25.
                'search_text' => VietnameseTokenizer::searchText(str_repeat($doc->title.' '.$c['heading'].' ', 2).$context.' '.$c['content']),
                'content_hash' => $hash,
                'embedding' => $prev?->embedding, 'embedding_model' => $prev?->embedding_model,
                'created_at' => now(), 'updated_at' => now(),
            ];
        }
        DB::transaction(function () use ($doc, $rows) {
            $doc->chunks()->delete();
            foreach (array_chunk($rows, 50) as $batch) {
                KbChunk::query()->insert($batch);
            }
        });
    }

    /**
     * Embed các đoạn chưa có vector (hoặc vector của model khác), lưu sau mỗi lô để lần sau làm tiếp phần còn lại.
     *
     * @return array{done: int, error: ?string, retry_after: ?int}
     */
    private function embedMissing(int $waitSeconds): array
    {
        $none = ['done' => 0, 'error' => null, 'retry_after' => null];
        if (! $this->embedder->enabled()) {
            return $none;
        }
        if (($cool = $this->embedder->coolingDown()) > 0 && $waitSeconds < $cool) {
            return ['done' => 0, 'error' => 'Nhà cung cấp embedding đang giới hạn tốc độ.', 'retry_after' => $cool];
        }
        if ($cool > 0) {
            sleep($cool);
        }
        $model = $this->embedder->signature();
        $todo = KbChunk::query()->with('document')
            ->where(fn ($q) => $q->whereNull('embedding')->orWhere('embedding_model', '!=', $model)->orWhereNull('embedding_model'))
            ->orderBy('id')->get()->values();
        if ($todo->isEmpty()) {
            return $none;
        }
        $texts = $todo->map(fn (KbChunk $c) => $c->context."\n".$c->document->title.($c->heading ? ' – '.$c->heading : '')."\n".$c->content)->all();

        return $this->embedder->embedBatches($texts, 'document', function (array $vectors, int $offset) use ($todo, $model) {
            foreach ($vectors as $i => $v) {
                $todo[$offset + $i]->forceFill(['embedding' => json_encode($v), 'embedding_model' => $model])->save();
            }
        }, $waitSeconds);
    }
}
