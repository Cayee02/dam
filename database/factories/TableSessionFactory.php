<?php

namespace Database\Factories;

use App\Enums\TableSessionStatus;
use App\Models\DiningTable;
use App\Models\TableSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TableSession>
 */
class TableSessionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'dining_table_id' => DiningTable::factory(),
            'guest_count' => $this->faker->numberBetween(1, 4),
            'status' => TableSessionStatus::Open,
            'notes' => null,
            'opened_by' => User::factory(),
            'opened_at' => now(),
            'closed_by' => null,
            'closed_at' => null,
        ];
    }

    public function billRequested(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TableSessionStatus::BillRequested,
        ]);
    }

    public function closed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TableSessionStatus::Closed,
            'closed_at' => now(),
            'closed_by' => User::factory(),
        ]);
    }
}
