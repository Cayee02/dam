<?php

namespace Database\Factories;

use App\Models\KitchenStation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KitchenStation>
 */
class KitchenStationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => $this->faker->unique()->randomElement(['Cocina', 'Bar', 'Postres', 'Parrilla']),
            'code' => strtoupper($this->faker->unique()->lexify('???')),
            'is_active' => true,
            'print_enabled' => true,
            'paper_size' => '80',
            'sort_order' => $this->faker->numberBetween(0, 20),
        ];
    }
}
