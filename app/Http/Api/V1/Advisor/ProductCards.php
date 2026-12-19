<?php

namespace App\Http\Api\V1\Advisor;

use App\Domain\Advisor\ProductMatch;
use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\ProductVariant;

/** Thẻ sản phẩm trong hội thoại. Giá và tồn luôn đọc lại từ CSDL (AI-08). */
class ProductCards
{
    /**
     * @param  list<int>  $variantIds
     * @param  array<int, list<string>>  $reasons  theo variant id
     * @return list<array<string, mixed>>
     */
    public static function forIds(array $variantIds, array $reasons = []): array
    {
        if ($variantIds === []) {
            return [];
        }
        $variants = ProductVariant::query()->whereIn('id', $variantIds)
            ->with(['product.primaryImage', 'product.category', 'stock'])->get()->keyBy('id');

        $cards = [];
        foreach ($variantIds as $id) {
            $v = $variants->get($id);
            if (! $v) {
                continue;
            }
            $p = $v->product;
            $sellable = $v->status === 'active' && $p->status === ProductStatus::Active && $p->category?->is_active;
            $cards[] = [
                'variant_id' => $v->id,
                'product_slug' => $p->slug,
                'name' => $p->name,
                'variant_label' => $v->label(),
                'price' => $v->price,
                'available' => $sellable && $v->available() > 0,
                'image_url' => $p->primaryImage?->url(),
                'reasons' => $reasons[$id] ?? [],
            ];
        }

        return $cards;
    }

    /** @param list<ProductMatch> $matches @return list<array<string, mixed>> */
    public static function forMatches(array $matches): array
    {
        $reasons = [];
        foreach ($matches as $m) {
            $reasons[$m->variant->id] = $m->reasons;
        }

        return self::forIds(array_keys($reasons), $reasons);
    }
}
