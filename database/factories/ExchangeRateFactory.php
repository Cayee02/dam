<?php

namespace Database\Factories;

use App\Enums\Currency;
use App\Models\ExchangeRate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExchangeRate>
 */
class ExchangeRateFactory extends Factory
{
    public function definition(): array
    {
        return [
            'from_currency' => Currency::USD,
            'to_currency' => Currency::PYG,
            'rate' => '7300.00000000',
            'effective_at' => now()->toDateString(),
            'note' => null,
            'created_by' => null,
        ];
    }
}
