<?php

namespace Database\Factories;

use App\Enums\BranchType;
use App\Models\Branch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Branch>
 */
class BranchFactory extends Factory
{
    protected $model = Branch::class;

    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->bothify('BR-##')),
            'name' => fake()->company().' Workshop',
            'type' => BranchType::Workshop,
            'phone' => fake()->phoneNumber(),
            'address' => fake()->streetAddress(),
            'city' => fake()->city(),
            'timezone' => 'UTC',
            'is_active' => true,
        ];
    }

    public function office(): static
    {
        return $this->state(fn () => [
            'type' => BranchType::Office,
            'code' => 'OF-'.fake()->unique()->numerify('##'),
            'name' => fake()->company().' Office',
        ]);
    }

    public function workshop(): static
    {
        return $this->state(fn () => [
            'type' => BranchType::Workshop,
        ]);
    }
}
