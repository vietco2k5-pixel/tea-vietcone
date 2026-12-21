<?php

namespace App\Domain\Ai\Harness\Tools;

use App\Domain\Advisor\Criteria;
use App\Domain\Advisor\ProductMatch;
use App\Domain\Advisor\ProductMatcher;
use App\Domain\Ai\Harness\Tool;
use App\Domain\Ai\Harness\ToolContext;
use App\Domain\Ai\Harness\ToolResult;
use App\Domain\Ai\Kb\HybridSearch;
use App\Domain\Catalog\Enums\Packaging;
use App\Domain\Catalog\Enums\Purpose;
use App\Domain\Catalog\Enums\Taste;
use App\Domain\Catalog\Enums\TeaType;
use App\Support\Money;

/**
 * Gợi ý sản phẩm: lọc sống trên CSDL (đang bán, còn hàng, ngân sách, loại, vị, độ chát, mục đích, bao bì)
 * rồi xếp hạng lại theo mức liên quan của câu hỏi trong kho tri thức (RAG trên tài liệu sản phẩm).
 */
class SearchProducts implements Tool
{
    public function __construct(private readonly ProductMatcher $matcher, private readonly HybridSearch $search) {}

    public function name(): string
    {
        return 'search_products';
    }

    public function scope(): string
    {
        return 'read_db';
    }

    public function requiresLogin(): bool
    {
        return false;
    }

    public function description(): string
    {
        return 'Tìm chè đang bán và còn hàng theo nhu cầu. Giá và tồn kho đọc trực tiếp từ hệ thống. Luôn dùng công cụ này trước khi nêu tên, giá sản phẩm.';
    }

    public function parameters(): array
    {
        $enum = fn (string $c) => array_map(fn ($x) => $x->value, $c::cases());

        return ['type' => 'object', 'properties' => [
            'query' => ['type' => 'string', 'description' => 'Mô tả nhu cầu bằng lời của khách, ví dụ "chè biếu sếp hộp sang"'],
            'tea_type' => ['type' => 'string', 'enum' => $enum(TeaType::class), 'description' => 'moc_cau=móc câu, non_tom=nõn tôm, dinh=chè đinh, dac_san=chè xanh đặc sản, tuyen_chon=trà tuyển chọn'],
            'taste' => ['type' => 'string', 'enum' => $enum(Taste::class)],
            'max_astringency' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 5, 'description' => 'Độ chát tối đa (ít chát = 2)'],
            'purpose' => ['type' => 'string', 'enum' => $enum(Purpose::class), 'description' => 'qua_bieu khi mua để biếu, tặng'],
            'min_budget' => ['type' => 'integer', 'description' => 'VND'],
            'max_budget' => ['type' => 'integer', 'description' => 'VND, "200k" = 200000'],
            'packaging' => ['type' => 'string', 'enum' => $enum(Packaging::class)],
            'weight_g' => ['type' => 'integer'],
            'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 5],
        ]];
    }

    public function run(array $args, ToolContext $ctx): ToolResult
    {
        $int = fn (string $k, int $lo, int $hi) => isset($args[$k]) && is_numeric($args[$k]) && (int) $args[$k] >= $lo && (int) $args[$k] <= $hi ? (int) $args[$k] : null;
        $enum = fn (string $k, string $c) => isset($args[$k]) && is_string($args[$k]) && $c::tryFrom($args[$k]) ? $args[$k] : null;
        $c = new Criteria(
            maxBudget: $int('max_budget', 1, 100_000_000), minBudget: $int('min_budget', 1, 100_000_000),
            teaType: $enum('tea_type', TeaType::class), taste: $enum('taste', Taste::class),
            maxAstringency: $int('max_astringency', 1, 5), purpose: $enum('purpose', Purpose::class),
            weightG: $int('weight_g', 1, 5000), packaging: $enum('packaging', Packaging::class),
        );
        $limit = $int('limit', 1, 5) ?? 3;
        $query = trim((string) ($args['query'] ?? ''));

        $matches = $this->matcher->match($c, $ctx->user, 12);
        if ($query !== '' && count($matches) > 1) {
            $rank = [];
            foreach ($this->search->search($query, ['product'], 12) as $i => $hit) {
                $rank[$hit['source_id']] = $i;
            }
            // Điểm luật (0..~10) cộng thưởng theo hạng RAG: hạng 1 +4, hạng 2 +3.5, ...
            usort($matches, fn (ProductMatch $a, ProductMatch $b) => [$this->boosted($b, $rank), $a->variant->price] <=> [$this->boosted($a, $rank), $b->variant->price]);
        }
        $matches = array_slice($matches, 0, $limit);

        if ($matches === []) {
            $hint = '';
            if ($c->maxBudget !== null) {
                $cheapest = $this->matcher->match(new Criteria(teaType: $c->teaType), null, 50);
                if ($cheapest !== []) {
                    $hint = ' Loại phù hợp rẻ nhất hiện có giá từ '.Money::vnd(min(array_map(fn (ProductMatch $m) => $m->variant->price, $cheapest))).'.';
                }
            }

            return ToolResult::ok(['items' => [], 'message' => 'Không có sản phẩm còn hàng khớp tiêu chí.'.$hint],
                'Hiện cửa hàng không có loại chè còn hàng khớp yêu cầu này.'.$hint.' Bạn thử đổi ngân sách hoặc loại chè nhé.');
        }

        $items = [];
        $products = [];
        $lines = [];
        foreach ($matches as $m) {
            $v = $m->variant;
            $p = $v->product;
            $items[] = [
                'variant_id' => $v->id, 'sku' => $v->sku, 'product' => $p->name, 'variant' => $v->label(), 'price' => $v->price,
                'price_text' => Money::vnd($v->price), 'in_stock' => $v->available() > 0, 'tea_type' => $p->tea_type?->label(),
                'taste' => $p->taste?->label(), 'astringency' => $p->astringency, 'reasons' => $m->reasons, 'url' => "/san-pham/{$p->slug}",
            ];
            $products[$v->id] = $m->reasons;
            $lines[] = "• {$p->name}, ".mb_strtolower($v->label()).': '.Money::vnd($v->price);
        }

        return ToolResult::ok(['items' => $items], "Mình gợi ý {$this->count($items)} lựa chọn còn hàng:\n".implode("\n", $lines), products: $products);
    }

    /** @param array<int, int> $rank */
    private function boosted(ProductMatch $m, array $rank): float
    {
        $r = $rank[$m->variant->product_id] ?? null;

        return $m->score + ($r === null ? 0 : max(0, 4 - $r * 0.5));
    }

    private function count(array $items): int
    {
        return count($items);
    }
}
