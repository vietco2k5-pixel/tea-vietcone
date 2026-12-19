<?php

namespace App\Http\Api\V1\Admin;

use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductAdminService;
use App\Domain\Catalog\ProductVariant;
use Illuminate\Http\JsonResponse;

class VariantAdminController
{
    public function __construct(private ProductAdminService $service) {}

    public function store(VariantRequest $request, Product $product): JsonResponse
    {
        $variant = $this->service->createVariant($product, $request->validated());

        return (new VariantResource($variant))->response()->setStatusCode(201);
    }

    public function update(VariantRequest $request, ProductVariant $variant): VariantResource
    {
        return new VariantResource($this->service->updateVariant($variant, $request->validated())->load('stock'));
    }
}
