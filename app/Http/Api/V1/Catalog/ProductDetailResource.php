<?php

namespace App\Http\Api\V1\Catalog;

use App\Domain\Catalog\Product;
use App\Domain\Catalog\Traceability;
use Illuminate\Http\Request;

/** @mixin Product */
class ProductDetailResource extends ProductCardResource
{
    public function toArray(Request $request): array
    {
        return parent::toArray($request) + [
            'description' => $this->description,
            'origin' => $this->origin,
            'brewing_guide' => $this->brewing_guide,
            'storage_guide' => $this->storage_guide,
            'traceability' => Traceability::present($this->traceability),
            'images' => $this->images->reject->isMissing()->map(fn ($i) => ['url' => $i->url(), 'alt' => $i->alt ?? $this->name])->values(),
            'variants' => $this->activeVariants->map(fn ($v) => [
                'id' => $v->id,
                'sku' => $v->sku,
                'weight_g' => $v->weight_g,
                'packaging' => $v->packaging->value,
                'packaging_label' => $v->packaging->label(),
                'label' => $v->label(),
                'price' => $v->price,
                'compare_at_price' => $v->compare_at_price,
                'available' => $v->available(),
                'in_stock' => $v->available() > 0,
            ])->values(),
        ];
    }
}
