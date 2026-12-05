<?php

namespace Tests\Unit;

use App\Enums\AuditEvent;
use App\Enums\KitchenTicketStatus;
use App\Enums\OrderItemStatus;
use App\Enums\PrintStatus;
use App\Models\AuditLog;
use App\Models\KitchenStation;
use App\Models\KitchenTicket;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\KitchenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class KitchenServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_send_creates_one_ticket_per_station_with_only_new_items(): void
    {
        $user = User::factory()->waiter()->create();
        $kitchen = KitchenStation::factory()->create(['code' => 'COC', 'name' => 'Cocina']);
        $bar = KitchenStation::factory()->create(['code' => 'BAR', 'name' => 'Bar']);
        $order = Order::factory()->create(['created_by' => $user->id]);

        $this->addItem($order, $user, $kitchen);
        $this->addItem($order, $user, $kitchen);
        $this->addItem($order, $user, $bar);

        $count = $this->app->make(KitchenService::class)->send($order, $user);

        $this->assertSame(2, $count);
        $this->assertSame('COC-001', $order->kitchenTickets()->where('kitchen_station_id', $kitchen->id)->first()->code);
        $this->assertSame('BAR-001', $order->kitchenTickets()->where('kitchen_station_id', $bar->id)->first()->code);
        $this->assertSame(3, $order->items()->where('status', OrderItemStatus::Sent)->count());
        $this->assertSame(2, $order->kitchenTickets()->where('kitchen_station_id', $kitchen->id)->first()->items()->count());
    }

    public function test_new_items_create_a_new_incremental_ticket_without_duplicates(): void
    {
        $user = User::factory()->waiter()->create();
        $kitchen = KitchenStation::factory()->create(['code' => 'COC']);
        $order = Order::factory()->create(['created_by' => $user->id]);
        $service = $this->app->make(KitchenService::class);

        $this->addItem($order, $user, $kitchen);
        $service->send($order, $user);

        $this->addItem($order, $user, $kitchen);
        $service->send($order, $user);

        $tickets = $order->kitchenTickets()->with('items')->orderBy('code')->get();

        $this->assertCount(2, $tickets);
        $this->assertSame('COC-001', $tickets[0]->code);
        $this->assertSame('COC-002', $tickets[1]->code);
        $this->assertCount(1, $tickets[0]->items);
        $this->assertCount(1, $tickets[1]->items);
        $this->assertNotSame($tickets[0]->items->first()->order_item_id, $tickets[1]->items->first()->order_item_id);
    }

    public function test_sending_twice_without_new_items_fails(): void
    {
        $user = User::factory()->waiter()->create();
        $kitchen = KitchenStation::factory()->create();
        $order = Order::factory()->create(['created_by' => $user->id]);
        $this->addItem($order, $user, $kitchen);

        $service = $this->app->make(KitchenService::class);
        $service->send($order, $user);

        $this->expectException(RuntimeException::class);
        $service->send($order, $user);
    }

    public function test_status_follows_the_allowed_transitions(): void
    {
        $user = User::factory()->kitchen()->create();
        $ticket = KitchenTicket::factory()->create();
        $ticket->items()->create([
            'order_item_id' => OrderItem::factory()->create(['order_id' => $ticket->order_id])->id,
            'quantity' => '1.0000',
            'product_name' => 'Bibimbap',
        ]);

        $service = $this->app->make(KitchenService::class);

        $this->assertSame(KitchenTicketStatus::Preparing, $service->advance($ticket, KitchenTicketStatus::Preparing, $user)->status);
        $this->assertSame(KitchenTicketStatus::Ready, $service->advance($ticket, KitchenTicketStatus::Ready, $user)->status);
        $this->assertSame(KitchenTicketStatus::Delivered, $service->advance($ticket, KitchenTicketStatus::Delivered, $user)->status);
        $this->assertSame(OrderItemStatus::Served->value, $ticket->items->first()->orderItem->status->value);
    }

    public function test_invalid_transition_is_rejected(): void
    {
        $user = User::factory()->kitchen()->create();
        $ticket = KitchenTicket::factory()->create();

        $this->expectException(RuntimeException::class);
        $this->app->make(KitchenService::class)->advance($ticket, KitchenTicketStatus::Delivered, $user);
    }

    public function test_print_failure_does_not_change_kitchen_status(): void
    {
        $user = User::factory()->kitchen()->create();
        $ticket = KitchenTicket::factory()->create();
        $service = $this->app->make(KitchenService::class);

        $updated = $service->failPrint($ticket, 'Impresora sin conexión', $user);

        $this->assertSame(KitchenTicketStatus::Pending, $updated->status);
        $this->assertSame(PrintStatus::Failed, $updated->print_status);
        $this->assertSame('Impresora sin conexión', $updated->print_error);
        $this->assertDatabaseHas('audit_logs', ['event' => AuditEvent::KitchenPrintFailed->value]);
    }

    public function test_reprint_is_counted_and_audited(): void
    {
        $user = User::factory()->waiter()->create();
        $ticket = KitchenTicket::factory()->create();
        $service = $this->app->make(KitchenService::class);

        $updated = $service->reprint($ticket, $user);

        $this->assertSame(1, $updated->reprint_count);
        $this->assertSame(PrintStatus::Pending, $updated->print_status);
        $this->assertSame(1, AuditLog::query()->where('event', AuditEvent::KitchenTicketReprinted->value)->count());
    }

    private function addItem(Order $order, User $user, KitchenStation $station): OrderItem
    {
        $product = Product::factory()->create(['kitchen_station_id' => $station->id]);

        return OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'added_by' => $user->id,
            'status' => OrderItemStatus::Draft,
        ]);
    }
}
