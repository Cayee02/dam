<?php

namespace Database\Factories;

use App\Enums\StockDirection;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockMovement>
 */
class StockMovementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'direction' => StockDirection::In,
            'quantity' => '10.0000',
            'stock_after' => '10.0000',
            'reason' => 'Ajuste manual',
            'created_by' => User::factory(),
        ];
    }
}
