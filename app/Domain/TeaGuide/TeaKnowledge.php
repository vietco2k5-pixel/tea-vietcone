<?php

namespace App\Domain\TeaGuide;

use Illuminate\Database\Eloquent\Model;

/** Một mục kiến thức pha hoặc bảo quản chè do cửa hàng quản lý (AI-09). */
class TeaKnowledge extends Model
{
    public const TOPICS = ['brewing' => 'Cách pha', 'storage' => 'Bảo quản', 'general' => 'Kiến thức chung'];

    protected $table = 'tea_knowledge';

    protected $fillable = ['topic', 'tea_type', 'title', 'content', 'keywords', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
