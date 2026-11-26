<?php

namespace Database\Factories;

use App\Models\DiningArea;
use App\Models\DiningTable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DiningTable>
 */
class DiningTableFactory extends Factory
{
    public function definition(): array
    {
        return [
            'dining_area_id' => DiningArea::factory(),
            'name' => 'Mesa '.$this->faker->unique()->numberBetween(1, 999),
            'capacity' => $this->faker->numberBetween(2, 8),
            'sort_order' => $this->faker->numberBetween(0, 50),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }
}
