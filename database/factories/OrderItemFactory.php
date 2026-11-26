<?php

namespace Database\Factories;

use App\Enums\Currency;
use App\Enums\OrderItemStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'product_id' => Product::factory(),
            'product_name' => $this->faker->word(),
            'product_description' => $this->faker->sentence(),
            'quantity' => '1.0000',
            'unit_price' => '100.0000',
            'currency' => Currency::PYG,
            'observation' => null,
            'status' => OrderItemStatus::Draft,
            'added_by' => User::factory(),
            'added_at' => now(),
        ];
    }
}
