<?php

namespace App\Http\Api\V1\Admin;

use App\Domain\Catalog\ImageLibrary;
use App\Domain\Catalog\Product;
use App\Domain\Catalog\Traceability;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Product */
class AdminProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'category_id' => $this->category_id,
            'category' => $this->whenLoaded('category', fn () => ['id' => $this->category->id, 'name' => $this->category->name]),
            'name' => $this->name,
            'slug' => $this->slug,
            'tea_type' => $this->tea_type->value,
            'origin' => $this->origin,
            'short_description' => $this->short_description,
            'description' => $this->description,
            'taste' => $this->taste->value,
            'astringency' => $this->astringency,
            'purposes' => $this->purposes ?? [],
            'brewing_guide' => $this->brewing_guide,
            'storage_guide' => $this->storage_guide,
            // Chỉ kèm ở trang sửa một sản phẩm (có nạp images).
            'traceability' => $this->whenLoaded('images', fn () => $this->traceability),
            'traceability_images' => $this->whenLoaded('images', fn () => (object) app(ImageLibrary::class)->urls(Traceability::imageRefs($this->traceability))),
            'status' => $this->status->value,
            'is_featured' => $this->is_featured,
            'sold_count' => $this->sold_count,
            'image' => $this->whenLoaded('primaryImage', fn () => $this->primaryImage?->url()),
            'images' => $this->whenLoaded('images', fn () => $this->images->reject->isMissing()->values()->map(fn ($i) => [
                'id' => $i->id, 'url' => $i->url(), 'alt' => $i->alt, 'is_primary' => $i->is_primary,
            ])),
            'variants' => $this->whenLoaded('variants', fn () => VariantResource::collection($this->variants)),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
