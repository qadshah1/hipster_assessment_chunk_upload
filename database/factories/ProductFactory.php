<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Product;

class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition()
    {
        return [
            'sku' => $this->faker->unique()->lexify('SKU???'),
            'name' => $this->faker->word(),
            'price' => $this->faker->numberBetween(50, 500),
        ];
    }
}
