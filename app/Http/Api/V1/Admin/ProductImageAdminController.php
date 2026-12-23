<?php

namespace App\Http\Api\V1\Admin;

use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductAdminService;
use App\Domain\Catalog\ProductImage;
use App\Support\StaticImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ProductImageAdminController
{
    public function __construct(private ProductAdminService $service) {}

    /** Ảnh có sẵn trong repo và số sản phẩm đang dùng từng ảnh. */
    public function library(): JsonResponse
    {
        $used = ProductImage::where('disk', 'static')->selectRaw('path, count(*) as n')->groupBy('path')->pluck('n', 'path');

        return response()->json(['data' => array_map(fn (string $path) => [
            'path' => $path, 'name' => mb_substr($path, mb_strlen('products/')), 'url' => StaticImage::url($path), 'used' => (int) ($used[$path] ?? 0),
        ], StaticImage::productLibrary())]);
    }

    public function store(Request $request, Product $product): JsonResponse
    {
        $data = $request->validate([
            'library' => ['nullable', 'string', 'max:191'],
            'image' => ['required_without:library', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'alt' => ['nullable', 'string', 'max:191'],
        ]);
        $alt = $data['alt'] ?? null;
        $image = isset($data['library'])
            ? $this->service->addLibraryImage($product, $data['library'], $alt)
            : $this->service->addImage($product, $data['image'], $alt);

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
