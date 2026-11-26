<?php

namespace Database\Factories;

use App\Models\ModifierGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ModifierGroup>
 */
class ModifierGroupFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => $this->faker->unique()->words(2, true),
            'description' => $this->faker->sentence(),
            'is_required' => false,
            'min_selections' => 0,
            'max_selections' => 2,
            'sort_order' => $this->faker->numberBetween(0, 50),
        ];
    }

    public function required(int $min = 1): static
    {
        return $this->state(fn (array $attributes) => [
            'is_required' => true,
            'min_selections' => $min,
        ]);
    }
}
