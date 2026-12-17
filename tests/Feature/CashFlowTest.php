<?php

namespace Tests\Feature;

use App\Enums\Currency;
use App\Enums\OrderStatus;
use App\Models\CashSession;
use App\Models\ExchangeRate;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemModifier;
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

        $this->assertSame('20000.0000', $order->fresh('payments.refunds')->paid());
        $this->assertSame('30000.0000', $order->fresh('payments.refunds')->balance());
        $this->assertSame($session->id, $order->payments()->first()->cash_session_id);
    }

    public function test_cash_can_be_registered_in_three_currencies_at_once(): void
    {
        $cashier = User::factory()->cashier()->create();
        $this->actingAs($cashier);
        $this->seed(PaymentMethodSeeder::class);
        $method = PaymentMethod::query()->where('code', 'efectivo')->firstOrFail();

        ExchangeRate::factory()->create([
            'from_currency' => Currency::USD,
            'to_currency' => Currency::PYG,
            'rate' => '7000.00000000',
            'effective_at' => now()->subDay(),
        ]);
        ExchangeRate::factory()->create([
            'from_currency' => Currency::BRL,
            'to_currency' => Currency::PYG,
            'rate' => '1300.00000000',
            'effective_at' => now()->subDay(),
        ]);

        Livewire::test('cash.index')
            ->set('opening.PYG', '100000')
            ->call('openSession');

        $order = $this->orderWithTotal('200000', $cashier);

        Livewire::test('cash.checkout')
            ->set('orderId', $order->id)
            ->call('selectMethod', $method->id)
            ->assertSet('amount', '200000')
            ->assertSee('cash-PYG', false)
            ->assertSee('cash-USD', false)
            ->assertSee('cash-BRL', false)
            ->assertSee('lr-cash-equivalents', false)
            ->assertDontSee(__('cash.checkout.received'))
            ->set('cashAmounts.PYG', '50000')
            ->set('cashAmounts.USD', '10')
            ->set('cashAmounts.BRL', '20')
            ->call('addPayment')
            ->assertSet('status', __('cash.checkout.payment_added'));

        $this->assertSame(3, $order->payments()->count());
        $this->assertSame('146000.0000', $order->fresh('payments.refunds')->paid());
        $this->assertSame('54000.0000', $order->fresh('payments.refunds')->balance());
        $this->assertSame(
            '7000.00000000',
            $order->payments()->where('currency', Currency::USD)->firstOrFail()->exchange_rate,
        );
        $this->assertSame(
            '1300.00000000',
            $order->payments()->where('currency', Currency::BRL)->firstOrFail()->exchange_rate,
        );
    }

    public function test_dashboard_shows_currency_cards_and_pending_orders(): void
    {
        $cashier = User::factory()->cashier()->create();
        $this->actingAs($cashier);

        Livewire::test('cash.index')
            ->set('opening.PYG', '100000')
            ->call('openSession');

        $this->orderWithTotal('50000', $cashier);

        $this->get(route('cash.index'))
            ->assertOk()
            ->assertSee('lr-cash-currency', false)
            ->assertSee('lr-cash-pending__row', false)
            ->assertSee('lr-shift-history', false)
            ->assertSee(__('cash.dashboard.history'))
            ->assertSee(__('cash.dashboard.expected'));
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

    public function test_orders_page_calculates_totals_without_lazy_loading(): void
    {
        $cashier = User::factory()->cashier()->create();
        $this->actingAs($cashier);
        $order = $this->orderWithTotal('50000', $cashier);

        $this->get(route('cash.orders'))
            ->assertOk()
            ->assertSee(__('cash.orders.title'))
            ->assertSee($order->currency->format('50000', app()->getLocale()));
    }

    public function test_orders_page_filters_pending_and_settled_orders(): void
    {
        $cashier = User::factory()->cashier()->create();
        $this->actingAs($cashier);

        $pending = $this->orderWithTotal('50000', $cashier);
        $settled = Order::factory()->create([
            'status' => OrderStatus::Open,
            'currency' => Currency::PYG,
            'created_by' => $cashier->id,
        ]);

        Livewire::test('cash.orders')
            ->assertSee(route('cash.checkout', $pending), false)
            ->assertSee(route('cash.order.ticket', $settled), false)
            ->set('statusFilter', 'pending')
            ->assertSee(route('cash.checkout', $pending), false)
            ->assertDontSee(route('cash.order.ticket', $settled), false)
            ->set('statusFilter', 'settled')
            ->assertSee(route('cash.order.ticket', $settled), false)
            ->assertDontSee(route('cash.checkout', $pending), false)
            ->set('search', 'Mesa inexistente')
            ->assertSee(__('cash.orders.no_matches'))
            ->call('clearFilters')
            ->assertSee(route('cash.checkout', $pending), false);
    }

    public function test_open_shift_shows_the_three_currencies_in_a_compact_grid(): void
    {
        $this->actingAs(User::factory()->cashier()->create());

        Livewire::test('cash.index')
            ->assertSee('lr-cash-money-grid', false)
            ->assertSee('lr-cash-money__code', false)
            ->assertSee(__('cash.dashboard.opening_hint'))
            ->assertSee(Currency::PYG->value)
            ->assertSee(Currency::USD->value)
            ->assertSee(Currency::BRL->value);
    }

    public function test_close_shift_uses_the_same_currency_cards(): void
    {
        $cashier = User::factory()->cashier()->create();
        $this->actingAs($cashier);

        Livewire::test('cash.index')
            ->set('opening.PYG', '100000')
            ->call('openSession')
            ->assertSee(__('cash.dashboard.counted_hint'))
            ->assertSee('lr-cash-money__code', false)
            ->assertSee('counted-PYG', false);
    }

    public function test_dashboard_pending_orders_render_with_multiple_items_and_a_modifier(): void
    {
        // Dos artículos en el pedido, uno con un adicional: una sola fila
        // no ejerce la protección contra carga perezosa de Eloquent (ver
        // nota en docs/TESTING_STRATEGY.md), así que la prueba original
        // con un solo artículo nunca detectó que faltaba `items.modifiers`.
        $cashier = User::factory()->cashier()->create();
        $this->actingAs($cashier);
        $this->orderWithTwoItemsAndModifier($cashier);

        $this->get(route('cash.index'))->assertOk();
    }

    public function test_orders_page_renders_with_multiple_items_and_a_modifier(): void
    {
        $cashier = User::factory()->cashier()->create();
        $this->actingAs($cashier);
        $this->orderWithTwoItemsAndModifier($cashier);

        $this->get(route('cash.orders'))->assertOk();
    }

    public function test_payment_can_be_confirmed_on_an_order_with_multiple_items_and_a_modifier(): void
    {
        // Reproduce el error reportado: cobrar un pedido con 2+ artículos
        // (uno con adicional) rompía dentro de PaymentService::confirm()
        // al bloquear el pedido y calcular el saldo sin cargar
        // items.modifiers.
        $cashier = User::factory()->cashier()->create();
        $this->actingAs($cashier);
        $this->seed(PaymentMethodSeeder::class);
        CashSession::factory()->create(['opened_by' => $cashier->id]);
        $method = PaymentMethod::query()->where('code', 'efectivo')->firstOrFail();
        $order = $this->orderWithTwoItemsAndModifier($cashier);

        Livewire::test('cash.checkout')
            ->set('orderId', $order->id)
            ->call('selectMethod', $method->id)
            ->set('amount', '52000')
            ->set('receivedAmount', '52000')
            ->call('addPayment')
            ->assertSet('status', __('cash.checkout.payment_added'));

        $this->assertSame('0.0000', $order->fresh(['items.modifiers', 'payments.refunds'])->balance());
    }

    public function test_cash_bundle_payment_can_be_confirmed_on_an_order_with_multiple_items_and_a_modifier(): void
    {
        $cashier = User::factory()->cashier()->create();
        $this->actingAs($cashier);
        $this->seed(PaymentMethodSeeder::class);
        CashSession::factory()->create(['opened_by' => $cashier->id]);
        $method = PaymentMethod::query()->where('code', 'efectivo')->firstOrFail();
        $order = $this->orderWithTwoItemsAndModifier($cashier);

        Livewire::test('cash.checkout')
            ->set('orderId', $order->id)
            ->call('selectMethod', $method->id)
            ->set('cashAmounts.PYG', '52000')
            ->call('addPayment')
            ->assertSet('status', __('cash.checkout.payment_added'));

        $this->assertSame('0.0000', $order->fresh(['items.modifiers', 'payments.refunds'])->balance());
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

    private function orderWithTwoItemsAndModifier(User $user): Order
    {
        $order = Order::factory()->create([
            'status' => OrderStatus::Open,
            'currency' => Currency::PYG,
            'created_by' => $user->id,
        ]);

        $firstItem = OrderItem::factory()->create([
            'order_id' => $order->id,
            'quantity' => '1.0000',
            'unit_price' => '30000',
            'added_by' => $user->id,
        ]);

        OrderItemModifier::query()->create([
            'order_item_id' => $firstItem->id,
            'modifier_id' => null,
            'modifier_name' => 'Extra salsa',
            'price_adjustment' => '2000.0000',
        ]);

        OrderItem::factory()->create([
            'order_id' => $order->id,
            'quantity' => '1.0000',
            'unit_price' => '20000',
            'added_by' => $user->id,
        ]);

        return $order;
    }
}
