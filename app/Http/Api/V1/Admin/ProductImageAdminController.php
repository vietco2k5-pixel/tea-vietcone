<?php

namespace App\Http\Api\V1\Admin;

use App\Domain\Catalog\ImageLibrary;
use App\Domain\Catalog\MediaImage;
use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductAdminService;
use App\Domain\Catalog\ProductImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ProductImageAdminController
{
    private const FILE_RULES = ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'];

    public function __construct(private ProductAdminService $service, private ImageLibrary $library) {}

    /** Kho ảnh: ảnh đã tải lên và ảnh trong repo, kèm số sản phẩm đang dùng. */
    public function library(): JsonResponse
    {
        return response()->json(['data' => $this->library->all()]);
    }

    public function upload(Request $request): JsonResponse
    {
        $data = $request->validate(['image' => ['required', ...self::FILE_RULES]]);
        $image = $this->library->store($data['image']);

        return response()->json(['data' => ['ref' => $image->ref(), 'name' => $image->name, 'url' => $image->url(), 'used' => 0, 'deletable' => true]], 201);
    }

    public function destroyMedia(MediaImage $media): Response
    {
        $this->library->delete($media);

        return response()->noContent();
    }

    public function store(Request $request, Product $product): JsonResponse
    {
        $data = $request->validate([
            'library' => ['nullable', 'string', 'max:191'],
            'image' => ['required_without:library', ...self::FILE_RULES],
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
