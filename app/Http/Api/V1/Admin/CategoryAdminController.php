<?php

namespace App\Http\Api\V1\Admin;

use App\Domain\Catalog\Category;
use App\Domain\Catalog\ProductAdminService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CategoryAdminController
{
    public function __construct(private ProductAdminService $service) {}

    public function index(): JsonResponse
    {
        return response()->json(['data' => Category::withCount('products')->orderBy('sort_order')->orderBy('name')->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules(true), [], ['name' => 'tên danh mục']);

        return response()->json(['data' => $this->service->createCategory($data)], 201);
    }

    public function update(Request $request, Category $category): JsonResponse
    {
        return response()->json(['data' => $this->service->updateCategory($category, $request->validate($this->rules(false), [], ['name' => 'tên danh mục']))]);
    }

    public function destroy(Category $category): Response
    {
        $this->service->deleteCategory($category);

        return response()->noContent();
    }

    private function rules(bool $creating): array
    {
        return [
            'name' => [$creating ? 'required' : 'sometimes', 'string', 'max:100'],
            'slug' => ['sometimes', 'nullable', 'string', 'max:120', 'regex:/^[a-z0-9-]+$/'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ];
    }
}
