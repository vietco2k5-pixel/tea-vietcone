<?php

namespace App\Http\Api\V1\Admin;

use App\Domain\Catalog\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ProductVariant */
class VariantResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            'sku' => $this->sku,
            'weight_g' => $this->weight_g,
            'packaging' => $this->packaging->value,
            'price' => $this->price,
            'compare_at_price' => $this->compare_at_price,
            'status' => $this->status,
            'sort_order' => $this->sort_order,
            'on_hand' => $this->stock?->on_hand ?? 0,
            'reserved' => $this->stock?->reserved ?? 0,
            'available' => $this->available(),
        ];
    }
}
