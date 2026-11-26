<?php

namespace Database\Factories;

use App\Enums\Currency;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'name' => $this->faker->unique()->words(2, true),
            'description' => $this->faker->sentence(),
            'price' => (string) $this->faker->randomFloat(2, 5, 500),
            'currency' => Currency::PYG,
            'cost' => null,
            'stock_quantity' => null,
            'unit' => null,
            'track_inventory' => false,
            'is_available' => true,
            'image_path' => null,
            'sort_order' => $this->faker->numberBetween(0, 50),
        ];
    }

    public function unavailable(): static
    {
        return $this->state(fn (array $attributes) => ['is_available' => false]);
    }
}
