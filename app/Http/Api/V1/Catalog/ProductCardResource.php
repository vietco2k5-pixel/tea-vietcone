<?php

namespace App\Http\Api\V1\Catalog;

use App\Domain\Catalog\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Product */
class ProductCardResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $variants = $this->activeVariants;

        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'category' => ['slug' => $this->category->slug, 'name' => $this->category->name],
            'tea_type' => $this->tea_type->value,
            'tea_type_label' => $this->tea_type->label(),
            'image' => $this->primaryImage?->url(),
            'min_price' => (int) ($this->min_price ?? $variants->min('price')),
            'max_price' => (int) ($this->max_price ?? $variants->max('price')),
            'packagings' => $variants->map(fn ($v) => $v->packaging->value)->unique()->values(),
            'weights' => $variants->pluck('weight_g')->unique()->sort()->values(),
            'taste' => $this->taste->value,
            'taste_label' => $this->taste->label(),
            'astringency' => $this->astringency,
            'purposes' => $this->purposes ?? [],
            'is_featured' => $this->is_featured,
            'in_stock' => (int) ($this->max_available ?? 0) > 0,
        ];
    }
}
