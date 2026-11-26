<?php

namespace Database\Factories;

use App\Models\DiningArea;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DiningArea>
 */
class DiningAreaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => $this->faker->unique()->randomElement(['Salón principal', 'Terraza', 'VIP', 'Sushi bar']),
            'description' => $this->faker->sentence(),
            'sort_order' => $this->faker->numberBetween(0, 20),
            'is_active' => true,
        ];
    }
}
