<?php

namespace Tests\Unit;

use App\Enums\OrderItemStatus;
use App\Enums\PaymentStatus;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\RestaurantProfile;
use App\Models\User;
use App\Services\RefundService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class RefundServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_refund_marks_item_returned_and_reduces_paid_amount(): void
    {
        $user = User::factory()->cashier()->create();
        $item = OrderItem::factory()->create([
            'status' => OrderItemStatus::Served,
            'quantity' => '1.0000',
            'unit_price' => '40.0000',
            'added_by' => $user->id,
        ]);
        $payment = Payment::factory()->create([
            'order_id' => $item->order_id,
            'amount_base' => '100.0000',
            'status' => PaymentStatus::Confirmed,
            'created_by' => $user->id,
        ]);

        $refund = $this->app->make(RefundService::class)->refundItem($item, 'Plato frío', $user);

        $this->assertSame('40.0000', $refund->amount);
        $this->assertSame(OrderItemStatus::Returned, $item->fresh()->status);
        $this->assertSame(PaymentStatus::PartiallyRefunded, $payment->fresh()->status);
        $this->assertSame('60.0000', $item->order->fresh('payments.refunds')->paid());
    }

    public function test_full_refund_marks_payment_refunded(): void
    {
        $user = User::factory()->admin()->create();
        $item = OrderItem::factory()->create([
            'status' => OrderItemStatus::Served,
            'quantity' => '1.0000',
            'unit_price' => '50.0000',
            'added_by' => $user->id,
        ]);
        $payment = Payment::factory()->create([
            'order_id' => $item->order_id,
            'amount_base' => '50.0000',
            'status' => PaymentStatus::Confirmed,
            'created_by' => $user->id,
        ]);

        $this->app->make(RefundService::class)->refundItem($item, 'Devolución total', $user);

        $this->assertSame(PaymentStatus::Refunded, $payment->fresh()->status);
        $this->assertSame('0.0000', $item->order->fresh('payments.refunds')->paid());
    }

    public function test_refund_cannot_exceed_payment(): void
    {
        $user = User::factory()->cashier()->create();
        $item = OrderItem::factory()->create([
            'status' => OrderItemStatus::Served,
            'unit_price' => '80.0000',
            'added_by' => $user->id,
        ]);
        Payment::factory()->create([
            'order_id' => $item->order_id,
            'amount_base' => '50.0000',
            'status' => PaymentStatus::Confirmed,
            'created_by' => $user->id,
        ]);

        $this->expectException(RuntimeException::class);
        $this->app->make(RefundService::class)->refundItem($item, 'Error', $user);
    }

    public function test_waiter_cannot_refund(): void
    {
        $user = User::factory()->waiter()->create();
        $item = OrderItem::factory()->create([
            'status' => OrderItemStatus::Served,
            'unit_price' => '10.0000',
            'added_by' => $user->id,
        ]);
        Payment::factory()->create([
            'order_id' => $item->order_id,
            'amount_base' => '20.0000',
            'created_by' => $user->id,
        ]);

        $this->expectException(RuntimeException::class);
        $this->app->make(RefundService::class)->refundItem($item, 'Devolución', $user);
    }

    public function test_refund_restores_stock_when_enabled(): void
    {
        RestaurantProfile::current()->update(['inventory_enabled' => true]);
        $user = User::factory()->cashier()->create();
        $product = Product::factory()->create([
            'track_inventory' => true,
            'stock_quantity' => '5.0000',
        ]);
        $item = OrderItem::factory()->create([
            'product_id' => $product->id,
            'quantity' => '2.0000',
            'unit_price' => '20.0000',
            'status' => OrderItemStatus::Served,
            'added_by' => $user->id,
        ]);
        Payment::factory()->create([
            'order_id' => $item->order_id,
            'amount_base' => '40.0000',
            'created_by' => $user->id,
        ]);

        $this->app->make(RefundService::class)->refundItem($item, 'Devolución', $user);

        $this->assertSame('7.0000', $product->fresh()->stock_quantity);
    }
}
