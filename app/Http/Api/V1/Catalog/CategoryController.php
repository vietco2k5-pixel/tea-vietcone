<?php

namespace App\Http\Api\V1\Catalog;

use App\Domain\Catalog\Category;
use App\Support\StaticImage;
use Illuminate\Http\JsonResponse;

class CategoryController
{
    public function index(): JsonResponse
    {
        $categories = Category::where('is_active', true)
            ->withCount(['products as product_count' => fn ($q) => $q->visible()])
            ->orderBy('sort_order')->orderBy('name')->get()
            ->filter(fn ($c) => $c->product_count > 0)
            ->map(fn ($c) => [
                'id' => $c->id, 'name' => $c->name, 'slug' => $c->slug, 'description' => $c->description,
                'image' => $c->image_path ? StaticImage::url($c->image_path) : null, 'product_count' => $c->product_count,
            ])->values();

        return response()->json(['data' => $categories]);
    }
}
