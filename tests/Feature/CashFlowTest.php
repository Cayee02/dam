<?php

namespace Tests\Feature;

use App\Enums\Currency;
use App\Enums\OrderStatus;
use App\Models\CashSession;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentMethod;
use App\Models\User;
use Database\Seeders\PaymentMethodSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CashFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_can_open_shift_and_charge_an_order(): void
    {
        $cashier = User::factory()->cashier()->create();
        $this->actingAs($cashier);
        $this->seed(PaymentMethodSeeder::class);
        $method = PaymentMethod::query()->where('code', 'efectivo')->firstOrFail();

        Livewire::test('cash.index')
            ->set('opening.PYG', '100000')
            ->call('openSession')
            ->assertSet('status', __('cash.dashboard.session_opened'));

        $this->assertSame(1, CashSession::query()->count());
        $session = CashSession::query()->firstOrFail();
        $order = $this->orderWithTotal('50000', $cashier);

        Livewire::test('cash.checkout')
            ->set('orderId', $order->id)
            ->call('selectMethod', $method->id)
            ->set('amount', '20000')
            ->set('receivedAmount', '20000')
            ->call('addPayment')
            ->assertSet('status', __('cash.checkout.payment_added'));

        $this->assertSame('20000.0000', $order->fresh()->paid());
        $this->assertSame('30000.0000', $order->fresh()->balance());
        $this->assertSame($session->id, $order->payments()->first()->cash_session_id);
    }

    public function test_checkout_page_renders_with_single_root_element(): void
    {
        $cashier = User::factory()->cashier()->create();
        $this->actingAs($cashier);
        $order = $this->orderWithTotal('50000', $cashier);

        $this->get(route('cash.checkout', $order))
            ->assertOk()
            ->assertSee(__('cash.checkout.title'));
    }

    public function test_waiter_cannot_access_cash(): void
    {
        $this->actingAs(User::factory()->waiter()->create());

        $this->get(route('cash.index'))->assertForbidden();
        $this->get(route('cash.orders'))->assertForbidden();
    }

    public function test_precheck_and_receipt_are_printable_and_not_fiscal(): void
    {
        $cashier = User::factory()->cashier()->create();
        $this->actingAs($cashier);
        $this->seed(PaymentMethodSeeder::class);
        CashSession::factory()->create(['opened_by' => $cashier->id]);
        $order = $this->orderWithTotal('45000', $cashier);

        Livewire::test('cash.checkout')->set('orderId', $order->id)->call('printPrecheck');

        $precheck = $order->fresh()->prechecks()->firstOrFail();

        $this->get(route('cash.precheck.print', $precheck))
            ->assertOk()
            ->assertSee('PRE-001')
            ->assertSee(__('kitchen.labels.precheck_notice'));

        $method = PaymentMethod::query()->where('code', 'efectivo')->firstOrFail();

        Livewire::test('cash.checkout')
            ->set('orderId', $order->id)
            ->call('selectMethod', $method->id)
            ->set('amount', '45000')
            ->set('receivedAmount', '50000')
            ->call('addPayment');

        $payment = $order->fresh()->payments()->firstOrFail();

        $this->get(route('cash.payment.receipt', $payment))
            ->assertOk()
            ->assertSee(__('cash.receipt.internal'));
        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
    }

    public function test_payment_can_be_assigned_to_a_guest(): void
    {
        $cashier = User::factory()->cashier()->create();
        $this->actingAs($cashier);
        $this->seed(PaymentMethodSeeder::class);
        CashSession::factory()->create(['opened_by' => $cashier->id]);
        $method = PaymentMethod::query()->where('code', 'efectivo')->firstOrFail();
        $order = $this->orderWithTotal('100000', $cashier);

        Livewire::test('cash.checkout')
            ->set('orderId', $order->id)
            ->call('selectMethod', $method->id)
            ->set('amount', '25000')
            ->set('receivedAmount', '25000')
            ->set('guestNumber', 2)
            ->call('addPayment');

        $this->assertSame(2, $order->fresh()->payments()->first()->guest_number);
    }

    private function orderWithTotal(string $total, User $user): Order
    {
        $order = Order::factory()->create([
            'currency' => Currency::PYG,
            'created_by' => $user->id,
        ]);

        OrderItem::factory()->create([
            'order_id' => $order->id,
            'quantity' => '1.0000',
            'unit_price' => $total,
            'added_by' => $user->id,
        ]);

        return $order;
    }
}
