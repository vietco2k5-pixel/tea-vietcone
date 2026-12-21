<?php

namespace App\Domain\Ai\Kb;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Một đoạn đã thêm ngữ cảnh (Contextual Retrieval). search_text là token BM25; embedding là JSON vector đã chuẩn hóa L2. */
class KbChunk extends Model
{
    protected $fillable = ['kb_document_id', 'chunk_index', 'heading', 'content', 'context', 'search_text', 'content_hash', 'embedding', 'embedding_model'];

    protected function casts(): array
    {
        return ['chunk_index' => 'integer'];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(KbDocument::class, 'kb_document_id');
    }

    /** @return list<float>|null */
    public function vector(): ?array
    {
        if (! $this->embedding) {
            return null;
        }
        $v = json_decode($this->embedding, true);

        return is_array($v) && $v !== [] ? array_map('floatval', $v) : null;
    }
}
