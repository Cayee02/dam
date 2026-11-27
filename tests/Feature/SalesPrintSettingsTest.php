<?php

namespace Tests\Feature;

use App\Enums\Currency;
use App\Models\Payment;
use App\Models\RestaurantProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SalesPrintSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_configure_sales_printing(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test('settings.sales-print')
            ->assertSee(__('sales_print.title'))
            ->assertSee('lr-ticket', false)
            ->set('paper', '58')
            ->set('font_size', 'large')
            ->set('copies', 2)
            ->set('footer_message', 'Gracias por tu compra')
            ->call('save')
            ->assertDispatched('toast');

        $settings = RestaurantProfile::current()->salesPrintSettings();

        $this->assertSame('58', $settings['paper']);
        $this->assertSame('large', $settings['font_size']);
        $this->assertSame(2, $settings['copies']);
        $this->assertSame('Gracias por tu compra', $settings['footer_message']);
        $this->assertFalse($settings['fiscal_qr']);
    }

    public function test_waiter_cannot_open_sales_print_settings(): void
    {
        $this->actingAs(User::factory()->waiter()->create());

        $this->get(route('settings.sales-print'))->assertForbidden();
    }

    public function test_payment_receipt_uses_the_saved_print_settings(): void
    {
        $user = User::factory()->admin()->create();
        $this->actingAs($user);

        $profile = RestaurantProfile::current();
        $profile->update([
            'sales_print_settings' => array_merge($profile->salesPrintSettings(), [
                'paper' => '58',
                'font_size' => 'large',
                'copies' => 2,
                'footer_message' => 'Vuelva pronto',
                'barcode' => false,
                'auto_print' => false,
            ]),
        ]);

        $payment = Payment::factory()->create([
            'currency' => Currency::PYG,
            'amount' => '50000.0000',
            'amount_base' => '50000.0000',
            'created_by' => $user->id,
            'confirmed_at' => now(),
        ]);

        $response = $this->get(route('cash.payment.receipt', $payment));

        $response->assertOk()
            ->assertSee('size: 58mm auto', false)
            ->assertSee('Vuelva pronto')
            ->assertSee('page-break', false)
            ->assertDontSee('lr-ticket__barcode', false);
    }
}
