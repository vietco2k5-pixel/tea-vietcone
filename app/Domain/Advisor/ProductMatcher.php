<?php

namespace App\Domain\Advisor;

use App\Domain\Advisor\Personalization\TasteProfile;
use App\Domain\Catalog\Enums\TeaType;
use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductVariant;
use App\Models\User;
use App\Support\Money;

/**
 * Lọc và chấm điểm biến thể trên CSDL (AI-02..AI-05). Giá và tồn đọc tại thời điểm gọi.
 * Lọc cứng: biến thể đang bán của sản phẩm hiển thị, còn hàng, đúng loại/bao bì/khối lượng, giá ≤ ngân sách.
 */
class ProductMatcher
{
    /** @return list<ProductMatch> */
    public function match(Criteria $c, ?User $u = null, int $limit = 3): array
    {
        $q = ProductVariant::query()
            ->select('product_variants.*')
            ->join('stock_levels', 'stock_levels.variant_id', '=', 'product_variants.id')
            ->where('product_variants.status', 'active')
            ->whereRaw('stock_levels.on_hand - stock_levels.reserved > 0')
            ->whereHas('product', fn ($p) => $p->visible())
            ->with(['product', 'stock']);

        if ($c->teaType !== null) {
            $q->whereHas('product', fn ($p) => $p->where('tea_type', $c->teaType));
        }
        if ($c->packaging !== null) {
            $q->where('product_variants.packaging', $c->packaging);
        }
        if ($c->weightG !== null) {
            $q->where('product_variants.weight_g', $c->weightG);
        }
        if ($c->maxBudget !== null) {
            $q->where('product_variants.price', '<=', $c->maxBudget);
        }

        $variants = $q->get();
        if ($variants->isEmpty()) {
            return [];
        }
        $maxSold = max(1, (int) $variants->max(fn (ProductVariant $v) => $v->product->sold_count));
        $liked = $u ? TasteProfile::for($u)['tea_types'] : [];

        $scored = $variants->map(fn (ProductVariant $v) => $this->score($v, $c, $maxSold, $liked))
            ->sort(fn (ProductMatch $a, ProductMatch $b) => [$b->score, $a->variant->price, $a->variant->id] <=> [$a->score, $b->variant->price, $b->variant->id]);

        return $scored->unique(fn (ProductMatch $m) => $m->variant->product_id)->take($limit)->values()->all();
    }

    /** @param array<string, float> $liked trọng số loại chè ưa thích của khách đăng nhập */
    private function score(ProductVariant $v, Criteria $c, int $maxSold, array $liked = []): ProductMatch
    {
        /** @var Product $p */
        $p = $v->product;
        $score = 0;
        $reasons = [];

        if ($c->teaType !== null) {
            $reasons[] = 'Đúng loại '.mb_strtolower(TeaType::from($c->teaType)->label());
        }
        if ($c->maxBudget !== null) {
            $reasons[] = 'Giá '.Money::vnd($v->price).', trong ngân sách '.Money::vnd($c->maxBudget);
        }
        if ($c->minBudget !== null && $v->price >= $c->minBudget) {
            $score += 2;
        }
        if ($c->taste !== null && $p->taste?->value === $c->taste) {
            $score += 3;
            $reasons[] = 'Vị '.mb_strtolower($p->taste->label());
        }
        if ($c->maxAstringency !== null && $p->astringency !== null && $p->astringency <= $c->maxAstringency) {
            $score += 2;
            $reasons[] = "Độ chát thấp ({$p->astringency}/5)";
        }
        if ($c->purpose !== null && in_array($c->purpose, (array) $p->purposes, true)) {
            $score += 3;
            $reasons[] = $c->purpose === 'qua_bieu' ? 'Hợp làm quà biếu' : 'Hợp uống hằng ngày';
        }
        if ($c->packaging !== null) {
            $reasons[] = $v->label();
        }
        if ($p->is_featured) {
            $score += 1;
        }
        $sold = (int) round(2 * $p->sold_count / $maxSold);
        if ($sold > 0) {
            $score += $sold;
            if ($sold === 2) {
                $reasons[] = 'Được mua nhiều';
            }
        }
        $type = $p->tea_type->value;
        if ($liked !== [] && isset($liked[$type])) {
            // Điểm cộng cá nhân tối đa +2, chỉ xếp hạng lại trong các biến thể đã qua lọc cứng.
            $bonus = (int) round(2 * $liked[$type] / max($liked));
            if ($bonus > 0) {
                $score += $bonus;
                $reasons[] = 'Hợp với loại chè bạn hay chọn';
            }
        }
        if ($reasons === []) {
            $reasons[] = $v->label().', giá '.Money::vnd($v->price);
        }

        return new ProductMatch($v, $score, $reasons);
    }
}
