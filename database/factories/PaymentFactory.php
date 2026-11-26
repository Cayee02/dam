<?php

namespace Database\Factories;

use App\Enums\Currency;
use App\Enums\PaymentStatus;
use App\Models\CashSession;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'payment_method_id' => PaymentMethod::factory(),
            'cash_session_id' => CashSession::factory(),
            'amount' => '100.0000',
            'currency' => Currency::PYG,
            'exchange_rate' => '1.00000000',
            'amount_base' => '100.0000',
            'reference' => null,
            'received_amount' => null,
            'change_amount' => null,
            'guest_number' => null,
            'status' => PaymentStatus::Confirmed,
            'idempotency_key' => null,
            'created_by' => User::factory(),
            'confirmed_at' => now(),
        ];
    }
}
