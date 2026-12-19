<?php

namespace App\Http\Api\V1\Admin;

use App\Domain\Audit\Audit;
use App\Domain\Catalog\ProductVariant;
use App\Domain\Inventory\InsufficientStock;
use App\Domain\Inventory\InventoryService;
use App\Domain\Inventory\StockMovement;
use App\Support\VietnameseText;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class InventoryAdminController
{
    public function __construct(private InventoryService $inventory) {}

    public function index(Request $request): JsonResponse
    {
        $f = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'low_stock' => ['nullable', 'boolean']]);
        $q = ProductVariant::query()->with(['product:id,name,slug', 'stock'])
            ->leftJoin('stock_levels', 'stock_levels.variant_id', '=', 'product_variants.id')
            ->select('product_variants.*')
            ->orderBy('product_variants.sku');
        if (! empty($f['q'])) {
            $term = VietnameseText::ascii($f['q']);
            $q->where(fn ($w) => $w->where('product_variants.sku', 'like', '%'.strtoupper($f['q']).'%')
                ->orWhereHas('product', fn ($p) => $p->where('name_search', 'like', "%{$term}%")));
        }
        if (! empty($f['low_stock'])) {
            $q->whereRaw('COALESCE(stock_levels.on_hand - stock_levels.reserved, 0) <= COALESCE(stock_levels.low_stock_threshold, 10)');
        }
        $page = $q->paginate(50)->withQueryString();

        return response()->json([
            'data' => collect($page->items())->map(fn (ProductVariant $v) => $this->row($v)),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }

    public function receive(Request $request, ProductVariant $variant): JsonResponse
    {
        $d = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:100000'], 'note' => ['nullable', 'string', 'max:255']]);
        $this->inventory->receive($variant, $d['quantity'], $d['note'] ?? 'Nhập kho', $request->user());
        Audit::record('inventory.receive', $variant, $d);

        return response()->json(['data' => $this->row($variant->fresh(['product', 'stock']))]);
    }

    public function issue(Request $request, ProductVariant $variant): JsonResponse
    {
        $d = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:100000'], 'note' => ['required', 'string', 'max:255']]);
        try {
            $this->inventory->issue($variant, $d['quantity'], $d['note'], $request->user());
        } catch (InsufficientStock $e) {
            throw ValidationException::withMessages(['quantity' => "Chỉ còn {$e->available} sản phẩm khả dụng."]);
        }
        Audit::record('inventory.issue', $variant, $d);

        return response()->json(['data' => $this->row($variant->fresh(['product', 'stock']))]);
    }

    public function adjust(Request $request, ProductVariant $variant): JsonResponse
    {
        $d = $request->validate([
            'on_hand' => ['required', 'integer', 'min:0', 'max:1000000'],
            'expected_on_hand' => ['nullable', 'integer', 'min:0'],
            'reason' => ['required', 'string', 'max:255'],
        ]);
        $this->inventory->adjust($variant, $d['on_hand'], $d['reason'], $request->user(), $d['expected_on_hand'] ?? null);
        Audit::record('inventory.adjust', $variant, $d);

        return response()->json(['data' => $this->row($variant->fresh(['product', 'stock']))]);
    }

    public function movements(ProductVariant $variant): JsonResponse
    {
        $page = StockMovement::where('variant_id', $variant->id)->with('actor:id,name')->orderByDesc('id')->paginate(50);

        return response()->json([
            'data' => collect($page->items())->map(fn (StockMovement $m) => [
                'id' => $m->id, 'type' => $m->type, 'quantity' => $m->quantity,
                'on_hand_after' => $m->on_hand_after, 'reserved_after' => $m->reserved_after,
                'reference' => $m->reference_type ? $m->reference_type.' #'.$m->reference_id : null,
                'note' => $m->note, 'actor' => $m->actor?->name, 'created_at' => $m->created_at?->toIso8601String(),
            ]),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }

    private function row(ProductVariant $v): array
    {
        return [
            'variant_id' => $v->id, 'sku' => $v->sku, 'label' => $v->label(),
            'product' => ['id' => $v->product->id, 'name' => $v->product->name],
            'on_hand' => $v->stock?->on_hand ?? 0, 'reserved' => $v->stock?->reserved ?? 0,
            'available' => $v->available(), 'low_stock_threshold' => $v->stock?->low_stock_threshold ?? 10,
        ];
    }
}
