<?php

namespace Tests\Unit;

use App\Enums\Currency;
use App\Enums\SplitMode;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\TableSession;
use App\Models\User;
use App\Services\SplitService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class SplitServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_shared_and_assigned_items_are_split_by_guest(): void
    {
        $user = User::factory()->waiter()->create();
        $session = TableSession::factory()->create(['guest_count' => 4, 'opened_by' => $user->id]);
        $order = Order::factory()->create([
            'table_session_id' => $session->id,
            'currency' => Currency::PYG,
            'created_by' => $user->id,
        ]);

        $shared = OrderItem::factory()->create([
            'order_id' => $order->id,
            'quantity' => '1.0000',
            'unit_price' => '100.0000',
            'assigned_to' => null,
            'added_by' => $user->id,
        ]);
        $assigned = OrderItem::factory()->create([
            'order_id' => $order->id,
            'quantity' => '1.0000',
            'unit_price' => '50.0000',
            'assigned_to' => 2,
            'added_by' => $user->id,
        ]);

        $rows = $this->app->make(SplitService::class)->calculate($order, SplitMode::Occupant);

        $this->assertCount(4, $rows);
        $this->assertSame('25.0000', $rows[0]['total']);
        $this->assertSame('75.0000', $rows[1]['total']);
        $this->assertSame('25.0000', $rows[2]['total']);
        $this->assertSame(SplitMode::Occupant, $order->fresh()->split_mode);
        $this->assertSame(4, $order->fresh()->splits()->count());
    }

    public function test_manual_amounts_must_match_total(): void
    {
        $user = User::factory()->waiter()->create();
        $session = TableSession::factory()->create(['guest_count' => 2, 'opened_by' => $user->id]);
        $order = Order::factory()->create([
            'table_session_id' => $session->id,
            'currency' => Currency::PYG,
            'created_by' => $user->id,
        ]);
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'quantity' => '1.0000',
            'unit_price' => '100.0000',
            'added_by' => $user->id,
        ]);

        $this->expectException(RuntimeException::class);
        $this->app->make(SplitService::class)->calculate($order, SplitMode::Manual, [], [
            1 => '40',
            2 => '40',
        ]);
    }

    public function test_manual_split_succeeds_when_amounts_match(): void
    {
        $user = User::factory()->waiter()->create();
        $session = TableSession::factory()->create(['guest_count' => 2, 'opened_by' => $user->id]);
        $order = Order::factory()->create([
            'table_session_id' => $session->id,
            'currency' => Currency::PYG,
            'created_by' => $user->id,
        ]);
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'quantity' => '1.0000',
            'unit_price' => '100.0000',
            'added_by' => $user->id,
        ]);

        $rows = $this->app->make(SplitService::class)->calculate($order, SplitMode::Manual, [], [
            1 => '60',
            2 => '40',
        ]);

        $this->assertSame('60.0000', $rows[0]['total']);
        $this->assertSame('40.0000', $rows[1]['total']);
    }
}
