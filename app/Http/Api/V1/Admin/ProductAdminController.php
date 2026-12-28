<?php

namespace App\Http\Api\V1\Admin;

use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductAdminService;
use App\Domain\Catalog\Traceability;
use App\Support\VietnameseText;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductAdminController
{
    public function __construct(private ProductAdminService $service) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $f = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:draft,active,inactive'],
            'category_id' => ['nullable', 'integer'],
        ]);
        $q = Product::with(['category', 'primaryImage', 'variants.stock'])->orderByDesc('id');
        if (! empty($f['q'])) {
            $term = VietnameseText::ascii($f['q']);
            $q->where(fn ($w) => $w->where('name_search', 'like', "%{$term}%")
                ->orWhereHas('variants', fn ($v) => $v->where('sku', 'like', '%'.strtoupper($f['q']).'%')));
        }
        $q->when($f['status'] ?? null, fn ($w, $s) => $w->where('status', $s))
            ->when($f['category_id'] ?? null, fn ($w, $c) => $w->where('category_id', $c));

        return AdminProductResource::collection($q->paginate(20)->withQueryString());
    }

    public function show(Product $product): AdminProductResource
    {
        return new AdminProductResource($product->load(['category', 'images', 'variants.stock', 'primaryImage']));
    }

    public function store(ProductRequest $request): JsonResponse
    {
        $product = $this->service->createProduct($this->fields($request));

        return (new AdminProductResource($product->load('category')))->response()->setStatusCode(201);
    }

    /** Xóa sản phẩm chưa có đơn, ngừng bán sản phẩm đã có đơn. permanent: xóa hẳn cả sản phẩm đã có đơn cũ. */
    public function remove(Request $request): JsonResponse
    {
        $data = $request->validate(['ids' => ['required', 'array', 'min:1', 'max:100'], 'ids.*' => ['integer'], 'permanent' => ['sometimes', 'boolean']]);

        return response()->json(['data' => $this->service->removeProducts($data['ids'], (bool) ($data['permanent'] ?? false))]);
    }

    public function update(ProductRequest $request, Product $product): AdminProductResource
    {
        return new AdminProductResource($this->service->updateProduct($product, $this->fields($request))->load('category'));
    }

    /** @return array<string, mixed> */
    private function fields(ProductRequest $request): array
    {
        $data = $request->validated();
        if (array_key_exists('traceability', $data)) {
            $data['traceability'] = Traceability::clean($data['traceability']);
        }

        return $data;
    }
}
