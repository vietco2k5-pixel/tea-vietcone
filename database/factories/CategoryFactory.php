<?php

namespace Database\Factories;

use App\Domain\Catalog\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Category> */
class CategoryFactory extends Factory
{
    protected $model = Category::class;

    public function definition(): array
    {
        $name = 'Danh mục '.Str::random(6);

        return ['name' => $name, 'slug' => Str::slug($name), 'is_active' => true];
    }
}
