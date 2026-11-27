<?php

namespace Tests\Feature;

use App\Enums\Currency;
use App\Models\ExchangeRate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ExchangeRatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_exchange_rate(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test('settings.exchange-rates')
            ->call('create')
            ->set('from', Currency::USD->value)
            ->set('to', Currency::PYG->value)
            ->set('rate', '7300.00000000')
            ->set('effective_at', now()->toDateString())
            ->call('save')
            ->assertSet('status', __('exchange_rates.created'));

        $this->assertDatabaseHas('exchange_rates', [
            'from_currency' => 'USD',
            'to_currency' => 'PYG',
            'rate' => '7300.00000000',
        ]);
    }

    public function test_duplicate_pair_and_date_is_rejected(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        ExchangeRate::factory()->create([
            'from_currency' => Currency::USD,
            'to_currency' => Currency::PYG,
            'effective_at' => now()->toDateString(),
        ]);

        Livewire::test('settings.exchange-rates')
            ->call('create')
            ->set('from', Currency::USD->value)
            ->set('to', Currency::PYG->value)
            ->set('rate', '7400')
            ->set('effective_at', now()->toDateString())
            ->call('save')
            ->assertHasErrors('effective_at');
    }

    public function test_quick_cards_save_dollar_and_real_rates(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test('settings.exchange-rates')
            ->assertSee('lr-rate-quick', false)
            ->assertSee('quick_usd', false)
            ->assertSee('quick_brl', false)
            ->set('quick_usd', '7300')
            ->assertSee('Gs. 730.000')
            ->assertSee('1 PYG = 0.000137')
            ->call('saveQuick', Currency::USD->value)
            ->assertSet('status', __('exchange_rates.quick_saved'))
            ->set('quick_brl', '1300')
            ->call('saveQuick', Currency::BRL->value);

        $this->assertDatabaseHas('exchange_rates', [
            'from_currency' => 'USD',
            'to_currency' => 'PYG',
            'rate' => '7300',
        ]);
        $this->assertDatabaseHas('exchange_rates', [
            'from_currency' => 'BRL',
            'to_currency' => 'PYG',
            'rate' => '1300',
        ]);
    }

    public function test_converter_calculates_without_saving(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        ExchangeRate::factory()->create([
            'from_currency' => Currency::USD,
            'to_currency' => Currency::PYG,
            'rate' => '7000.00000000',
        ]);

        Livewire::test('settings.exchange-rates')
            ->set('calc_amount', '2')
            ->set('calc_from', Currency::USD->value)
            ->set('calc_to', Currency::PYG->value)
            ->call('calculate')
            ->assertSet('calc_result', 'Gs. 14.000')
            ->assertSet('statusType', 'success');
    }

    public function test_converter_reports_missing_rate(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test('settings.exchange-rates')
            ->set('calc_amount', '10')
            ->set('calc_from', Currency::BRL->value)
            ->set('calc_to', Currency::USD->value)
            ->call('calculate')
            ->assertSet('statusType', 'danger');
    }

    public function test_non_admin_cannot_manage_exchange_rates(): void
    {
        $this->actingAs(User::factory()->cashier()->create());

        $this->get(route('settings.exchange-rates'))->assertForbidden();
    }
}
