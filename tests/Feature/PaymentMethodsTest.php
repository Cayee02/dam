<?php

namespace Tests\Feature;

use App\Enums\PaymentMethodType;
use App\Models\PaymentMethod;
use App\Models\User;
use Database\Seeders\PaymentMethodSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PaymentMethodsTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_payment_methods_are_seeded_with_translations(): void
    {
        $this->seed(PaymentMethodSeeder::class);

        $this->assertSame(5, PaymentMethod::query()->count());
        $cash = PaymentMethod::query()->where('code', 'efectivo')->firstOrFail();

        $this->assertSame(PaymentMethodType::Cash, $cash->type);
        $this->assertTrue($cash->is_active);
        $this->assertSame('Cash', $cash->translate('name', 'en'));
        $this->assertSame('현금', $cash->translate('name', 'ko'));
        $this->assertTrue(PaymentMethod::query()->where('code', 'transferencia')->firstOrFail()->requires_reference);
    }

    public function test_admin_can_create_payment_method(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test('settings.payment-methods')
            ->call('create')
            ->set('code', 'bancard')
            ->set('names.es', 'Bancard')
            ->set('names.en', 'Bancard')
            ->set('type', PaymentMethodType::Card->value)
            ->set('requires_reference', true)
            ->call('save')
            ->assertSet('status', __('payment_methods.created'));

        $method = PaymentMethod::query()->where('code', 'bancard')->firstOrFail();

        $this->assertSame(PaymentMethodType::Card, $method->type);
        $this->assertTrue($method->requires_reference);
    }

    public function test_payment_method_code_must_be_unique(): void
    {
        $this->seed(PaymentMethodSeeder::class);
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test('settings.payment-methods')
            ->call('create')
            ->set('code', 'efectivo')
            ->set('names.es', 'Efectivo')
            ->call('save')
            ->assertHasErrors('code');
    }

    public function test_non_admin_cannot_manage_payment_methods(): void
    {
        $this->actingAs(User::factory()->waiter()->create());

        $this->get(route('settings.payment-methods'))->assertForbidden();
    }
}
