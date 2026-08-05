<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->bothify('PRD-###')),
            'name' => fake()->words(3, true),
            'category' => fake()->randomElement(['Marketing', 'Stationery', 'Signage']),
            'unit' => fake()->randomElement(['piece', 'sheet', 'set']),
            'base_price' => fake()->randomFloat(2, 1, 200),
            'requires_design' => fake()->boolean(),
            'default_stage_route' => null,
            'is_active' => true,
        ];
    }
}
