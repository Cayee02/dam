<?php

namespace Database\Factories;

use App\Enums\KitchenTicketStatus;
use App\Enums\PrintStatus;
use App\Models\KitchenStation;
use App\Models\KitchenTicket;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KitchenTicket>
 */
class KitchenTicketFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'kitchen_station_id' => KitchenStation::factory(),
            'code' => 'COC-001',
            'status' => KitchenTicketStatus::Pending,
            'print_status' => PrintStatus::Pending,
            'print_error' => null,
            'reprint_count' => 0,
            'printed_at' => null,
            'sent_at' => now(),
            'created_by' => User::factory(),
        ];
    }
}
