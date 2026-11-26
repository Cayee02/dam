<?php

namespace Database\Factories;

use App\Enums\Currency;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\TableSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'table_session_id' => TableSession::factory(),
            'status' => OrderStatus::Open,
            'currency' => Currency::PYG,
            'created_by' => User::factory(),
        ];
    }
}
