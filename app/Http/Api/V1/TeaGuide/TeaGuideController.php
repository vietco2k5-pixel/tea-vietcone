<?php

namespace App\Http\Api\V1\TeaGuide;

use App\Domain\TeaGuide\TeaKnowledge;
use Illuminate\Http\JsonResponse;

/** Trang Cách pha chè: kiến thức đang bật (FR-12). */
class TeaGuideController
{
    public function __invoke(): JsonResponse
    {
        return response()->json(['data' => TeaKnowledge::query()->where('is_active', true)
            ->orderByRaw("CASE topic WHEN 'brewing' THEN 0 WHEN 'storage' THEN 1 ELSE 2 END")->orderBy('tea_type')->orderBy('id')
            ->get(['id', 'topic', 'tea_type', 'title', 'content'])]);
    }
}
