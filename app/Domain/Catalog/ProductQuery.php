<?php

namespace App\Domain\Catalog;

use App\Domain\Advisor\Personalization\TasteProfile;
use App\Models\User;
use App\Support\VietnameseText;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/** Truy vấn danh sách sản phẩm công khai: tìm kiếm không dấu, lọc, sắp xếp (FR-02, FR-03). */
class ProductQuery
{
    public const MAX_PER_PAGE = 48;

    public const DEFAULT_PER_PAGE = 12;

    /** Biểu thức SQL: số lượng khả dụng của một biến thể. */
    public static function availableSql(string $variantAlias = 'pv'): string
    {
        return "COALESCE((SELECT sl.on_hand - sl.reserved FROM stock_levels sl WHERE sl.variant_id = {$variantAlias}.id), 0)";
    }

    public function base(): Builder
    {
        return Product::query()->visible()
            ->select('products.*')
            ->selectSub($this->variantAgg('MIN(pv.price)'), 'min_price')
            ->selectSub($this->variantAgg('MAX(pv.price)'), 'max_price')
            ->selectSub($this->variantAgg('MAX('.self::availableSql().')'), 'max_available')
            ->with(['category', 'primaryImage', 'activeVariants.stock']);
    }

    /** @param array<string, mixed> $f */
    public function search(array $f, ?User $u = null): LengthAwarePaginator
    {
        $q = $this->base();

        if (! empty($f['q'])) {
            foreach (explode(' ', VietnameseText::ascii((string) $f['q'])) as $word) {
                if ($word !== '') {
                    $q->where('products.name_search', 'like', '%'.addcslashes($word, '%_\\').'%');
                }
            }
        }
        if (! empty($f['category'])) {
            $q->whereHas('category', fn ($c) => $c->where('slug', $f['category']));
        }
        if (! empty($f['tea_type'])) {
            $q->whereIn('products.tea_type', $this->list($f['tea_type']));
        }
        if (! empty($f['purpose'])) {
            $q->where(function ($w) use ($f) {
                foreach ($this->list($f['purpose']) as $p) {
                    $w->orWhereJsonContains('products.purposes', $p);
                }
            });
        }

        $variantFilters = array_filter([
            'min_price' => $f['min_price'] ?? null,
            'max_price' => $f['max_price'] ?? null,
            'weight' => $f['weight'] ?? null,
            'packaging' => $f['packaging'] ?? null,
        ], fn ($v) => $v !== null && $v !== '');
        if ($variantFilters) {
            $q->whereHas('variants', function ($v) use ($variantFilters) {
                $v->where('status', 'active');
                if (isset($variantFilters['min_price'])) {
                    $v->where('price', '>=', (int) $variantFilters['min_price']);
                }
                if (isset($variantFilters['max_price'])) {
                    $v->where('price', '<=', (int) $variantFilters['max_price']);
                }
                if (isset($variantFilters['weight'])) {
                    $v->whereIn('weight_g', array_map('intval', $this->list($variantFilters['weight'])));
                }
                if (isset($variantFilters['packaging'])) {
                    $v->whereIn('packaging', $this->list($variantFilters['packaging']));
                }
            });
        }
        if (! empty($f['in_stock'])) {
            $q->whereExists(fn ($e) => $e->select(DB::raw(1))->from('product_variants as pv')
                ->whereColumn('pv.product_id', 'products.id')->where('pv.status', 'active')
                ->whereRaw(self::availableSql().' > 0'));
        }

        $sort = $f['sort'] ?? 'newest';
        $liked = $sort === 'for_you' && $u ? TasteProfile::for($u)['tea_types'] : [];
        if ($liked !== []) {
            // Khách đăng nhập: xếp theo trọng số loại chè trong hồ sơ, rồi bán chạy.
            $case = 'CASE products.tea_type '.implode(' ', array_fill(0, count($liked), 'WHEN ? THEN ?')).' ELSE 0 END';
            $bindings = [];
            foreach ($liked as $type => $w) {
                array_push($bindings, $type, $w);
            }
            $q->orderByRaw("{$case} DESC", $bindings);
        }

        match ($sort) {
            'price_asc' => $q->orderBy('min_price')->orderBy('products.id'),
            'price_desc' => $q->orderByDesc('min_price')->orderBy('products.id'),
            'popular', 'relevance', 'for_you' => $q->orderByDesc('products.sold_count')->orderByDesc('products.is_featured')->orderBy('products.id'),
            default => $q->orderByDesc('products.created_at')->orderByDesc('products.id'),
        };

        $perPage = min(self::MAX_PER_PAGE, max(1, (int) ($f['per_page'] ?? self::DEFAULT_PER_PAGE)));

        return $q->paginate($perPage)->withQueryString();
    }

    private function variantAgg(string $expr): \Illuminate\Database\Query\Builder
    {
        return DB::table('product_variants as pv')->selectRaw($expr)
            ->whereColumn('pv.product_id', 'products.id')->where('pv.status', 'active');
    }

    /** @return list<string> */
    private function list(mixed $value): array
    {
        return array_values(array_filter(array_map('trim', is_array($value) ? $value : explode(',', (string) $value))));
    }
}
