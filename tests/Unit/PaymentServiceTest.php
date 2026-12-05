<?php

namespace Tests\Unit;

use App\Enums\Currency;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethodType;
use App\Enums\PaymentStatus;
use App\Models\CashSession;
use App\Models\ExchangeRate;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class PaymentServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_mixed_payments_close_the_balance(): void
    {
        $user = User::factory()->cashier()->create();
        $method = PaymentMethod::factory()->create(['type' => PaymentMethodType::Cash]);
        $session = CashSession::factory()->create(['opened_by' => $user->id]);
        $order = $this->orderWithTotal('100.0000', $user);

        $service = $this->app->make(PaymentService::class);

        $first = $service->confirm($this->data($order, $method, '40.00', '40.00'), $user, $session);
        $this->assertSame('40.0000', $order->fresh('payments.refunds')->paid());
        $this->assertSame('60.0000', $order->fresh('payments.refunds')->balance());

        $service->confirm($this->data($order, $method, '60.00', '60.00'), $user, $session);

        $this->assertSame('0.0000', $order->fresh('payments.refunds')->balance());
        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
        $this->assertSame(PaymentStatus::Confirmed, $first['payment']->status);
    }

    public function test_idempotency_key_prevents_duplicate_payment(): void
    {
        $user = User::factory()->cashier()->create();
        $method = PaymentMethod::factory()->create(['type' => PaymentMethodType::Cash]);
        $session = CashSession::factory()->create(['opened_by' => $user->id]);
        $order = $this->orderWithTotal('100.0000', $user);
        $data = $this->data($order, $method, '30.00', '30.00');
        $data['idempotency_key'] = 'fixed-key-123';

        $service = $this->app->make(PaymentService::class);
        $first = $service->confirm($data, $user, $session);
        $second = $service->confirm($data, $user, $session);

        $this->assertFalse($first['duplicate']);
        $this->assertTrue($second['duplicate']);
        $this->assertSame($first['payment']->id, $second['payment']->id);
        $this->assertSame(1, Payment::query()->count());
    }

    public function test_payment_in_another_currency_uses_rate_and_snapshot(): void
    {
        ExchangeRate::factory()->create([
            'from_currency' => Currency::USD,
            'to_currency' => Currency::PYG,
            'rate' => '7000.00000000',
        ]);

        $user = User::factory()->cashier()->create();
        $method = PaymentMethod::factory()->create(['type' => PaymentMethodType::Card]);
        $session = CashSession::factory()->create(['opened_by' => $user->id]);
        $order = $this->orderWithTotal('100000.0000', $user);

        $data = $this->data($order, $method, '10.00');
        $data['currency'] = Currency::USD->value;

        $result = $this->app->make(PaymentService::class)->confirm($data, $user, $session);

        $this->assertSame('70000.0000', $result['payment']->amount_base);
        $this->assertSame('10.0000', $result['payment']->amount);
        $this->assertSame('7000.00000000', $result['payment']->exchange_rate);
    }

    public function test_payment_cannot_exceed_balance(): void
    {
        $user = User::factory()->cashier()->create();
        $method = PaymentMethod::factory()->create(['type' => PaymentMethodType::Card]);
        $session = CashSession::factory()->create(['opened_by' => $user->id]);
        $order = $this->orderWithTotal('50.0000', $user);

        $this->expectException(RuntimeException::class);
        $this->app->make(PaymentService::class)->confirm($this->data($order, $method, '60.00'), $user, $session);
    }

    public function test_cash_change_is_calculated(): void
    {
        $user = User::factory()->cashier()->create();
        $method = PaymentMethod::factory()->create(['type' => PaymentMethodType::Cash]);
        $session = CashSession::factory()->create(['opened_by' => $user->id]);
        $order = $this->orderWithTotal('40.0000', $user);

        $result = $this->app->make(PaymentService::class)
            ->confirm($this->data($order, $method, '40.00', '50.00'), $user, $session);

        $this->assertSame('50.0000', $result['payment']->received_amount);
        $this->assertSame('10.0000', $result['payment']->change_amount);
    }

    public function test_reference_is_required_when_method_demands_it(): void
    {
        $user = User::factory()->cashier()->create();
        $method = PaymentMethod::factory()->create([
            'type' => PaymentMethodType::Transfer,
            'requires_reference' => true,
        ]);
        $session = CashSession::factory()->create(['opened_by' => $user->id]);
        $order = $this->orderWithTotal('100.0000', $user);

        $this->expectException(RuntimeException::class);
        $this->app->make(PaymentService::class)->confirm($this->data($order, $method, '20.00'), $user, $session);
    }

    public function test_inactive_method_is_rejected(): void
    {
        $user = User::factory()->cashier()->create();
        $method = PaymentMethod::factory()->create(['is_active' => false]);
        $session = CashSession::factory()->create(['opened_by' => $user->id]);
        $order = $this->orderWithTotal('100.0000', $user);

        $this->expectException(RuntimeException::class);
        $this->app->make(PaymentService::class)->confirm($this->data($order, $method, '20.00'), $user, $session);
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

    /**
     * @return array<string, mixed>
     */
    private function data(Order $order, PaymentMethod $method, string $amount, ?string $received = null): array
    {
        return [
            'order_id' => $order->id,
            'payment_method_id' => $method->id,
            'amount' => $amount,
            'currency' => Currency::PYG->value,
            'reference' => null,
            'received_amount' => $received,
            'guest_number' => null,
            'idempotency_key' => (string) Str::uuid(),
        ];
    }
}
