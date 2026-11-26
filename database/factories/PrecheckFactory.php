<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\Precheck;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Precheck>
 */
class PrecheckFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'code' => 'PRE-001',
            'reprint_count' => 0,
            'printed_at' => now(),
            'created_by' => User::factory(),
        ];
    }
}
