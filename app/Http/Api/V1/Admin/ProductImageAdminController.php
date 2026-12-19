<?php

namespace App\Http\Api\V1\Admin;

use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductAdminService;
use App\Domain\Catalog\ProductImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ProductImageAdminController
{
    public function __construct(private ProductAdminService $service) {}

    public function store(Request $request, Product $product): JsonResponse
    {
        $data = $request->validate([
            'image' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'alt' => ['nullable', 'string', 'max:191'],
        ]);
        $image = $this->service->addImage($product, $data['image'], $data['alt'] ?? null);

        return response()->json(['data' => [
            'id' => $image->id, 'url' => $image->url(), 'alt' => $image->alt, 'is_primary' => $image->is_primary,
        ]], 201);
    }

    public function primary(ProductImage $image): Response
    {
        $this->service->setPrimaryImage($image);

        return response()->noContent();
    }

    public function destroy(ProductImage $image): Response
    {
        $this->service->deleteImage($image);

        return response()->noContent();
    }
}
