<?php

namespace Tests\Feature;

use App\Enums\ChargeType;
use App\Enums\Currency;
use App\Models\CashSession;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentMethod;
use App\Models\RestaurantProfile;
use App\Models\User;
use App\Services\DiscountService;
use App\Services\TableSessionService;
use Brick\Math\BigDecimal;
use Database\Seeders\PaymentMethodSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class DiscountAndServiceChargeTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_configure_a_percentage_service_charge(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test('admin.settings')
            ->set('service_charge_enabled', true)
            ->set('service_charge_type', 'percentage')
            ->set('service_charge_value', '10')
            ->set('service_charge_label', 'Servicio')
            ->call('save');

        $settings = RestaurantProfile::current()->serviceChargeSettings();

        $this->assertTrue($settings['enabled']);
        $this->assertSame('percentage', $settings['type']);
        $this->assertSame('10', $settings['value']);
    }

    public function test_new_orders_snapshot_the_service_charge_configured_at_open_time(): void
    {
        RestaurantProfile::current()->update([
            'service_charge_settings' => [
                'enabled' => true,
                'type' => ChargeType::Percentage->value,
                'value' => '10',
                'label' => 'Servicio',
            ],
        ]);

        $waiter = User::factory()->waiter()->create();
        $this->actingAs($waiter);
        $table = DiningTable::factory()->create();

        $session = app(TableSessionService::class)->open($table, 2, $waiter);
        $order = $session->activeOrders()->firstOrFail();

        $this->assertSame(ChargeType::Percentage, $order->service_charge_type);
        $this->assertSame(0, BigDecimal::of($order->service_charge_value)->compareTo(BigDecimal::of('10')));

        // Changing the setting afterward must not alter the already-open order.
        RestaurantProfile::current()->update([
            'service_charge_settings' => [
                'enabled' => true,
                'type' => ChargeType::Percentage->value,
                'value' => '20',
                'label' => 'Servicio',
            ],
        ]);

        $this->assertSame(0, BigDecimal::of($order->fresh()->service_charge_value)->compareTo(BigDecimal::of('10')));
    }

    public function test_cashier_can_apply_a_discount_at_checkout(): void
    {
        $cashier = User::factory()->cashier()->create();
        $this->actingAs($cashier);
        CashSession::factory()->create(['opened_by' => $cashier->id]);
        $order = $this->orderWithTotal('100000', $cashier);

        Livewire::test('cash.checkout')
            ->set('orderId', $order->id)
            ->call('openDiscount')
            ->set('discountType', 'percentage')
            ->set('discountValue', '10')
            ->set('discountReason', 'Cliente frecuente')
            ->call('applyDiscount')
            ->assertSet('status', __('cash.discount.applied'));

        $fresh = $order->fresh(['items.modifiers', 'payments.refunds']);
        $this->assertSame('10000.0000', $fresh->discountAmount());
        $this->assertSame('90000.0000', $fresh->total());
        $this->assertSame($cashier->id, $fresh->discount_applied_by);
        $this->assertSame('Cliente frecuente', $fresh->discount_reason);
    }

    public function test_discount_can_be_applied_without_a_reason(): void
    {
        $cashier = User::factory()->cashier()->create();
        $this->actingAs($cashier);
        CashSession::factory()->create(['opened_by' => $cashier->id]);
        $order = $this->orderWithTotal('100000', $cashier);

        Livewire::test('cash.checkout')
            ->set('orderId', $order->id)
            ->call('openDiscount')
            ->set('discountType', 'percentage')
            ->set('discountValue', '10')
            ->set('discountReason', '')
            ->call('applyDiscount')
            ->assertHasNoErrors()
            ->assertSet('status', __('cash.discount.applied'));

        $fresh = $order->fresh(['items.modifiers', 'payments.refunds']);
        $this->assertSame('10000.0000', $fresh->discountAmount());
        $this->assertNull($fresh->discount_reason);
    }

    public function test_discount_cannot_be_changed_once_the_order_has_a_confirmed_payment(): void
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
            ->set('amount', '50000')
            ->set('receivedAmount', '50000')
            ->call('addPayment');

        $this->expectException(RuntimeException::class);

        app(DiscountService::class)->apply(
            $order->fresh(),
            ChargeType::Fixed,
            '5000',
            'Intento tardío',
            $cashier,
        );
    }

    public function test_discount_can_be_removed(): void
    {
        $cashier = User::factory()->cashier()->create();
        $this->actingAs($cashier);
        $order = $this->orderWithTotal('100000', $cashier);

        app(DiscountService::class)->apply($order, ChargeType::Fixed, '10000', 'Promo', $cashier);

        Livewire::test('cash.checkout')
            ->set('orderId', $order->id)
            ->call('openDiscount')
            ->call('removeDiscount')
            ->assertSet('status', __('cash.discount.removed'));

        $this->assertNull($order->fresh()->discount_type);
        $this->assertSame('100000.0000', $order->fresh(['items.modifiers', 'payments.refunds'])->total());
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
