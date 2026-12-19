<?php

namespace App\Http\Api\V1\Catalog;

use App\Domain\Advisor\Personalization\ProductView;
use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductQuery;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController
{
    public function __construct(private ProductQuery $query) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:120'],
            'tea_type' => ['nullable', 'string', 'max:100'],
            'purpose' => ['nullable', 'string', 'max:100'],
            'packaging' => ['nullable', 'string', 'max:100'],
            'weight' => ['nullable', 'string', 'max:100'],
            'min_price' => ['nullable', 'integer', 'min:0'],
            'max_price' => ['nullable', 'integer', 'min:0'],
            'in_stock' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'in:price_asc,price_desc,newest,popular,relevance,for_you'],
            'per_page' => ['nullable', 'integer', 'min:1'],
        ]);

        return ProductCardResource::collection($this->query->search($filters, $request->user('sanctum')));
    }

    public function show(Request $request, string $slug): ProductDetailResource
    {
        $product = $this->query->base()->where('products.slug', $slug)
            ->with(['images', 'activeVariants.stock'])->firstOrFail();
        if ($user = $request->user('sanctum')) {
            ProductView::record($user, $product->id);
        }

        return new ProductDetailResource($product);
    }

    public function related(string $slug): AnonymousResourceCollection
    {
        $product = Product::visible()->where('slug', $slug)->firstOrFail();
        $items = $this->query->base()->where('products.category_id', $product->category_id)
            ->where('products.id', '!=', $product->id)
            ->orderByDesc('products.sold_count')->orderBy('products.id')->limit(4)->get();

        return ProductCardResource::collection($items);
    }
}
