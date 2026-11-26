<?php

namespace Database\Factories;

use App\Enums\Currency;
use App\Enums\RefundStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Refund>
 */
class RefundFactory extends Factory
{
    public function definition(): array
    {
        return [
            'payment_id' => Payment::factory(),
            'order_id' => Order::factory(),
            'order_item_id' => OrderItem::factory(),
            'amount' => '25.0000',
            'currency' => Currency::PYG,
            'reason' => $this->faker->sentence(),
            'status' => RefundStatus::Completed,
            'created_by' => User::factory(),
            'approved_by' => null,
            'approved_at' => null,
        ];
    }
}
