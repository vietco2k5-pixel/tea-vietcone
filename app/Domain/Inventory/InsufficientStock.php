<?php

namespace App\Domain\Inventory;

use RuntimeException;

class InsufficientStock extends RuntimeException
{
    public function __construct(public readonly int $variantId, public readonly int $available, public readonly int $requested)
    {
        parent::__construct("Biến thể #{$variantId} chỉ còn {$available} sản phẩm khả dụng (yêu cầu {$requested}).");
    }
}
