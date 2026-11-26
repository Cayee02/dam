<?php

namespace Database\Factories;

use App\Models\Modifier;
use App\Models\ModifierGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Modifier>
 */
class ModifierFactory extends Factory
{
    public function definition(): array
    {
        return [
            'modifier_group_id' => ModifierGroup::factory(),
            'name' => $this->faker->unique()->words(2, true),
            'price_adjustment' => (string) $this->faker->randomFloat(2, 0, 20),
            'is_available' => true,
            'sort_order' => $this->faker->numberBetween(0, 50),
        ];
    }
}
