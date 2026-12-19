<?php

namespace Database\Factories;

use App\Domain\Catalog\Category;
use App\Domain\Catalog\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Product> */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        $name = 'Chè '.Str::random(8);

        return [
            'category_id' => Category::factory(),
            'name' => $name,
            'slug' => Str::slug($name),
            'tea_type' => 'moc_cau',
            'taste' => 'dam',
            'astringency' => 3,
            'purposes' => ['uong_hang_ngay'],
            'status' => 'active',
        ];
    }
}
