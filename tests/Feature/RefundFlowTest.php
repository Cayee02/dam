<?php

namespace Tests\Feature;

use App\Enums\OrderItemStatus;
use App\Enums\PaymentStatus;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\RestaurantProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RefundFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_can_return_item_from_checkout(): void
    {
        $cashier = User::factory()->cashier()->create();
        $this->actingAs($cashier);
        $item = OrderItem::factory()->create([
            'status' => OrderItemStatus::Served,
            'unit_price' => '30.0000',
            'added_by' => $cashier->id,
        ]);
        Payment::factory()->create([
            'order_id' => $item->order_id,
            'amount_base' => '30.0000',
            'status' => PaymentStatus::Confirmed,
            'created_by' => $cashier->id,
        ]);

        Livewire::test('cash.checkout')
            ->set('orderId', $item->order_id)
            ->call('startReturn', $item->id)
            ->set('returnReason', 'Plato frío')
            ->call('refundItem')
            ->assertSet('status', __('refunds.returned'));

        $this->assertSame(OrderItemStatus::Returned, $item->fresh()->status);
        $this->assertSame(1, $item->order->fresh()->refunds()->count());
    }

    public function test_admin_can_adjust_stock_after_enabling_inventory(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        RestaurantProfile::current()->update(['inventory_enabled' => true]);
        $product = Product::factory()->create([
            'track_inventory' => true,
            'stock_quantity' => '2.0000',
        ]);

        Livewire::test('admin.settings')
            ->set('inventory_enabled', true)
            ->call('save');

        Livewire::test('inventory.index')
            ->set('productId', (string) $product->id)
            ->set('direction', 'in')
            ->set('quantity', '4')
            ->set('reason', 'Reposición')
            ->call('adjust')
            ->assertSet('status', __('inventory.saved'));

        $this->assertSame('6.0000', $product->fresh()->stock_quantity);
        $this->assertSame(1, $product->fresh()->stockMovements()->count());
    }

    public function test_waiter_cannot_open_inventory(): void
    {
        $this->actingAs(User::factory()->waiter()->create());

        $this->get(route('inventory.index'))->assertForbidden();
    }
}
