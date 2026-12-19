<?php

namespace App\Domain\Advisor;

use App\Domain\Catalog\ProductVariant;

/** Một biến thể được gợi ý kèm điểm và lý do (đặt tên ProductMatch vì "match" là từ khóa của PHP). */
final class ProductMatch
{
    /** @param list<string> $reasons */
    public function __construct(
        public readonly ProductVariant $variant,
        public readonly int $score,
        public readonly array $reasons,
    ) {}
}
