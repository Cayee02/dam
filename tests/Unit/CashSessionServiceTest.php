<?php

namespace Tests\Unit;

use App\Enums\CashSessionStatus;
use App\Enums\Currency;
use App\Enums\PaymentMethodType;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Services\CashSessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class CashSessionServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_open_creates_session_with_currencies(): void
    {
        $user = User::factory()->cashier()->create();

        $session = $this->app->make(CashSessionService::class)->open($user, [
            'PYG' => '100000',
            'USD' => '50',
        ]);

        $this->assertSame(CashSessionStatus::Open, $session->status);
        $this->assertCount(2, $session->currencies);
        $this->assertSame('100000.0000', $session->currencies->firstWhere('currency', Currency::PYG)->opening_amount);
    }

    public function test_cannot_open_two_sessions(): void
    {
        $user = User::factory()->cashier()->create();
        $service = $this->app->make(CashSessionService::class);
        $service->open($user, ['PYG' => '0']);

        $this->expectException(RuntimeException::class);
        $service->open($user, ['PYG' => '0']);
    }

    public function test_close_records_difference_per_currency(): void
    {
        $user = User::factory()->cashier()->create();
        $service = $this->app->make(CashSessionService::class);
        $session = $service->open($user, ['PYG' => '100000']);

        $method = PaymentMethod::factory()->create(['type' => PaymentMethodType::Cash]);
        $order = Order::factory()->create(['created_by' => $user->id]);
        Payment::factory()->create([
            'order_id' => $order->id,
            'cash_session_id' => $session->id,
            'payment_method_id' => $method->id,
            'amount' => '50000',
            'currency' => Currency::PYG,
            'amount_base' => '50000',
            'created_by' => $user->id,
        ]);

        $closed = $service->close($session->fresh(), $user, ['PYG' => '200000']);

        $this->assertSame(CashSessionStatus::Closed, $closed->status);
        $this->assertSame('200000.0000', $closed->currencies->first()->counted_amount);
        $this->assertSame('50000.0000', $closed->currencies->first()->difference);
    }

    public function test_require_open_throws_when_no_session(): void
    {
        $this->expectException(RuntimeException::class);
        $this->app->make(CashSessionService::class)->requireOpen();
    }
}
