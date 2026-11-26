<?php

namespace Database\Factories;

use App\Enums\PaymentMethodType;
use App\Models\PaymentMethod;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentMethod>
 */
class PaymentMethodFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => $this->faker->unique()->slug(2),
            'name' => $this->faker->unique()->word(),
            'type' => PaymentMethodType::Other,
            'requires_reference' => false,
            'is_active' => true,
            'sort_order' => $this->faker->numberBetween(0, 50),
            'icon' => 'bi-cash-coin',
        ];
    }
}
