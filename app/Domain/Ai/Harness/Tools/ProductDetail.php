<?php

namespace App\Domain\Ai\Harness\Tools;

use App\Domain\Ai\Harness\Tool;
use App\Domain\Ai\Harness\ToolContext;
use App\Domain\Ai\Harness\ToolResult;
use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductVariant;
use App\Domain\Catalog\Traceability;
use App\Support\Money;
use App\Support\VietnameseText;

/** Chi tiết một sản phẩm: các quy cách, giá, tình trạng còn hàng, cách pha và bảo quản (đọc sống). */
class ProductDetail implements Tool
{
    public function name(): string
    {
        return 'get_product_detail';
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
        return 'Xem chi tiết một sản phẩm theo tên hoặc mã (SKU): các quy cách, giá, còn hàng hay không, cách pha, bảo quản.';
    }

    public function parameters(): array
    {
        return ['type' => 'object', 'properties' => [
            'product' => ['type' => 'string', 'description' => 'Tên sản phẩm, slug hoặc mã SKU (ví dụ TC001)'],
        ], 'required' => ['product']];
    }

    public function run(array $args, ToolContext $ctx): ToolResult
    {
        $q = trim((string) ($args['product'] ?? ''));
        if ($q === '') {
            return ToolResult::denied('Thiếu tên sản phẩm.', 'invalid');
        }
        $p = $this->find($q);
        if (! $p) {
            return ToolResult::ok(['found' => false], "Mình không tìm thấy sản phẩm \"{$q}\" đang bán. Bạn mô tả nhu cầu để mình gợi ý loại khác nhé.");
        }

        $variants = [];
        $products = [];
        $lines = [];
        foreach ($p->activeVariants()->with('stock')->get() as $v) {
            /** @var ProductVariant $v */
            $avail = $v->available();
            $variants[] = ['variant_id' => $v->id, 'sku' => $v->sku, 'label' => $v->label(), 'price' => $v->price, 'price_text' => Money::vnd($v->price),
                'availability' => $avail <= 0 ? 'het_hang' : ($avail <= 5 ? 'sap_het' : 'con_hang')];
            if ($avail > 0 && count($products) < 3) {
                $products[$v->id] = [];
            }
            $lines[] = "• {$v->label()}: ".Money::vnd($v->price).($avail <= 0 ? ' (hết hàng)' : '');
        }

        return ToolResult::ok([
            'found' => true, 'name' => $p->name, 'tea_type' => $p->tea_type?->label(), 'taste' => $p->taste?->label(),
            'astringency' => $p->astringency, 'origin' => $p->origin, 'short_description' => $p->short_description,
            'brewing_guide' => $p->brewing_guide, 'storage_guide' => $p->storage_guide,
            'traceability' => Traceability::text($p->traceability) ?: null, 'variants' => $variants, 'url' => "/san-pham/{$p->slug}",
        ], "{$p->name}:\n".implode("\n", $lines), products: $products, sources: [['title' => $p->name, 'url' => "/san-pham/{$p->slug}"]]);
    }

    private function find(string $q): ?Product
    {
        $base = fn () => Product::query()->visible();
        if (preg_match('/\b(TC\d{3,})\b/i', $q, $m)) {
            $v = ProductVariant::query()->where('sku', strtoupper($m[1]))->first();
            if ($v) {
                return $base()->find($v->product_id);
            }
        }
        $ascii = VietnameseText::ascii($q);

        return $base()->where('slug', $q)->first()
            ?? $base()->where('name_search', $ascii)->first()
            ?? $base()->where('name_search', 'like', '%'.$ascii.'%')->orderBy('id')->first();
    }
}
