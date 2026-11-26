<?php

namespace Tests\Unit;

use App\Enums\OrderStatus;
use App\Enums\TableSessionStatus;
use App\Models\DiningTable;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\User;
use App\Services\TableSessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class TableSessionServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_opening_a_table_creates_session_and_order(): void
    {
        $table = DiningTable::factory()->create(['capacity' => 4]);
        $user = User::factory()->waiter()->create();

        $session = $this->app->make(TableSessionService::class)->open($table, 3, $user);

        $this->assertSame(TableSessionStatus::Open, $session->status);
        $this->assertSame(3, $session->guest_count);
        $this->assertTrue($session->orders()->where('status', OrderStatus::Open)->exists());
        $this->assertSame('occupied', $table->fresh()->status()->value);
    }

    public function test_a_table_cannot_have_two_active_sessions(): void
    {
        $table = DiningTable::factory()->create();
        $user = User::factory()->waiter()->create();
        $service = $this->app->make(TableSessionService::class);

        $service->open($table, 2, $user);

        $this->expectException(RuntimeException::class);
        $service->open($table->fresh(), 2, $user);
    }

    public function test_over_capacity_requires_confirmation(): void
    {
        $table = DiningTable::factory()->create(['capacity' => 2]);
        $user = User::factory()->waiter()->create();
        $service = $this->app->make(TableSessionService::class);

        try {
            $service->open($table, 4, $user);
            $this->fail('Se esperaba excepción por exceder capacidad.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('capacidad', mb_strtolower($exception->getMessage()));
        }

        $session = $service->open($table, 4, $user, true);
        $this->assertSame(4, $session->guest_count);
    }

    public function test_session_can_be_transferred_to_a_free_table(): void
    {
        $user = User::factory()->waiter()->create();
        $source = DiningTable::factory()->create(['name' => 'Mesa 1']);
        $target = DiningTable::factory()->create(['name' => 'Mesa 2']);
        $service = $this->app->make(TableSessionService::class);
        $session = $service->open($source, 2, $user);

        $moved = $service->transfer($session, $target, $user);

        $this->assertSame($target->id, $moved->dining_table_id);
        $this->assertSame('free', $source->fresh()->status()->value);
        $this->assertSame('occupied', $target->fresh()->status()->value);
    }

    public function test_merging_moves_items_and_frees_source_table(): void
    {
        $user = User::factory()->waiter()->create();
        $source = DiningTable::factory()->create(['name' => 'Mesa 1', 'capacity' => 4]);
        $target = DiningTable::factory()->create(['name' => 'Mesa 2', 'capacity' => 6]);
        $service = $this->app->make(TableSessionService::class);
        $sourceSession = $service->open($source, 2, $user);
        $targetSession = $service->open($target, 3, $user);

        OrderItem::factory()->create([
            'order_id' => $sourceSession->orders()->first()->id,
            'added_by' => $user->id,
        ]);

        $result = $service->merge($sourceSession, $targetSession, $user);

        $this->assertSame(5, $result->guest_count);
        $this->assertSame(1, $targetSession->orders()->first()->items()->count());
        $this->assertSame(TableSessionStatus::Closed->value, $sourceSession->fresh()->status->value);
        $this->assertSame('free', $source->fresh()->status()->value);
    }

    public function test_table_with_pending_balance_cannot_be_closed(): void
    {
        $user = User::factory()->waiter()->create();
        $table = DiningTable::factory()->create();
        $service = $this->app->make(TableSessionService::class);
        $session = $service->open($table, 2, $user);

        OrderItem::factory()->create([
            'order_id' => $session->orders()->first()->id,
            'added_by' => $user->id,
            'unit_price' => '100.0000',
        ]);

        $this->expectException(RuntimeException::class);
        $service->close($session, $user);
    }

    public function test_table_can_be_closed_when_order_is_paid(): void
    {
        $user = User::factory()->cashier()->create();
        $table = DiningTable::factory()->create();
        $service = $this->app->make(TableSessionService::class);
        $session = $service->open($table, 2, $user);
        $order = $session->orders()->first();

        OrderItem::factory()->create([
            'order_id' => $order->id,
            'added_by' => $user->id,
            'unit_price' => '100.0000',
        ]);
        Payment::factory()->create([
            'order_id' => $order->id,
            'amount_base' => '100.0000',
            'created_by' => $user->id,
        ]);

        $closed = $service->close($session, $user);

        $this->assertSame(TableSessionStatus::Closed, $closed->status);
        $this->assertSame(OrderStatus::Closed, $order->fresh()->status);
        $this->assertSame('free', $table->fresh()->status()->value);
    }
}
