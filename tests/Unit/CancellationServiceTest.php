<?php

namespace Tests\Unit;

use App\Enums\OrderEventType;
use App\Enums\OrderItemStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\RestaurantProfile;
use App\Models\User;
use App\Services\CancellationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class CancellationServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_waiter_can_cancel_a_draft_item_with_reason(): void
    {
        $user = User::factory()->waiter()->create();
        $order = Order::factory()->create(['created_by' => $user->id]);
        $item = OrderItem::factory()->create([
            'order_id' => $order->id,
            'added_by' => $user->id,
            'status' => OrderItemStatus::Draft,
        ]);

        $result = $this->app->make(CancellationService::class)->cancel($item, 'Cliente se arrepintió', $user);

        $this->assertSame(OrderItemStatus::Cancelled, $result->status);
        $this->assertSame('Cliente se arrepintió', $result->cancellation_reason);
        $this->assertSame($user->id, $result->cancelled_by);
        $this->assertDatabaseHas('order_events', [
            'order_id' => $order->id,
            'event' => OrderEventType::ItemCancelled->value,
        ]);
    }

    public function test_waiter_cannot_cancel_a_sent_item(): void
    {
        $user = User::factory()->waiter()->create();
        $item = OrderItem::factory()->create([
            'status' => OrderItemStatus::Sent,
            'added_by' => $user->id,
        ]);

        $this->expectException(RuntimeException::class);
        $this->app->make(CancellationService::class)->cancel($item, 'Error', $user);
    }

    public function test_paid_order_item_cannot_be_cancelled(): void
    {
        $user = User::factory()->admin()->create();
        $item = OrderItem::factory()->create([
            'status' => OrderItemStatus::Served,
            'added_by' => $user->id,
        ]);
        Payment::factory()->create([
            'order_id' => $item->order_id,
            'amount_base' => '100.0000',
            'created_by' => $user->id,
        ]);

        $this->expectException(RuntimeException::class);
        $this->app->make(CancellationService::class)->cancel($item, 'Error', $user);
    }

    public function test_cancel_restores_stock_when_inventory_is_enabled(): void
    {
        RestaurantProfile::current()->update(['inventory_enabled' => true]);
        $user = User::factory()->admin()->create();
        $product = Product::factory()->create([
            'track_inventory' => true,
            'stock_quantity' => '10.0000',
        ]);
        $item = OrderItem::factory()->create([
            'product_id' => $product->id,
            'quantity' => '2.0000',
            'status' => OrderItemStatus::Sent,
            'added_by' => $user->id,
        ]);

        $this->app->make(CancellationService::class)->cancel($item, 'Cliente se fue', $user);

        $this->assertSame('12.0000', $product->fresh()->stock_quantity);
        $this->assertSame(1, $product->fresh()->stockMovements()->count());
    }

    public function test_empty_reason_uses_a_default_value(): void
    {
        $user = User::factory()->waiter()->create();
        $item = OrderItem::factory()->create(['added_by' => $user->id]);

        $result = $this->app->make(CancellationService::class)->cancel($item, '', $user);

        $this->assertSame(OrderItemStatus::Cancelled, $result->status);
        $this->assertSame(__('pos.cancel_default_reason'), $result->cancellation_reason);
    }
}
