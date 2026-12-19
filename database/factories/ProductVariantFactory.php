<?php

namespace Database\Factories;

use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ProductVariant> */
class ProductVariantFactory extends Factory
{
    protected $model = ProductVariant::class;

    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'sku' => 'SKU'.$this->faker->unique()->numerify('#####'),
            'weight_g' => 200,
            'packaging' => 'goi',
            'price' => 100000,
            'status' => 'active',
        ];
    }
}
