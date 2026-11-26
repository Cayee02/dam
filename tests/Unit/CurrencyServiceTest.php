<?php

namespace Tests\Unit;

use App\Enums\Currency;
use App\Models\ExchangeRate;
use App\Services\CurrencyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class CurrencyServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_converts_with_the_latest_effective_rate(): void
    {
        ExchangeRate::factory()->create([
            'from_currency' => Currency::USD,
            'to_currency' => Currency::PYG,
            'rate' => '7000.00000000',
            'effective_at' => now()->subDays(2),
        ]);
        ExchangeRate::factory()->create([
            'from_currency' => Currency::USD,
            'to_currency' => Currency::PYG,
            'rate' => '7300.00000000',
            'effective_at' => now()->subDay(),
        ]);

        $service = $this->app->make(CurrencyService::class);

        $this->assertSame('14600.0000', $service->convert('2', Currency::USD, Currency::PYG));
    }

    public function test_inverse_rate_is_calculated_when_only_opposite_exists(): void
    {
        ExchangeRate::factory()->create([
            'from_currency' => Currency::USD,
            'to_currency' => Currency::PYG,
            'rate' => '7000.00000000',
        ]);

        $service = $this->app->make(CurrencyService::class);

        $this->assertSame('1.0000', $service->convert('7000', Currency::PYG, Currency::USD));
    }

    public function test_same_currency_does_not_need_a_rate(): void
    {
        $service = $this->app->make(CurrencyService::class);

        $this->assertSame('25.0000', $service->convert('25', Currency::PYG, Currency::PYG));
    }

    public function test_missing_rate_throws_a_clear_exception(): void
    {
        $service = $this->app->make(CurrencyService::class);

        $this->expectException(RuntimeException::class);
        $service->convert('10', Currency::BRL, Currency::USD);
    }
}
