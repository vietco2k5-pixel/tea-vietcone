<?php

namespace App\Domain\Ai\Kb;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Tài liệu nguồn của kho tri thức: sản phẩm, kiến thức chè hoặc chính sách (dựng sống từ CSDL). */
class KbDocument extends Model
{
    public const TYPES = ['product' => 'Sản phẩm', 'knowledge' => 'Kiến thức chè', 'policy' => 'Chính sách'];

    protected $fillable = ['source_key', 'doc_type', 'source_id', 'title', 'content', 'content_hash', 'meta'];

    protected function casts(): array
    {
        return ['meta' => 'array'];
    }

    public function chunks(): HasMany
    {
        return $this->hasMany(KbChunk::class)->orderBy('chunk_index');
    }
}
