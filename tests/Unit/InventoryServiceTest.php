<?php

namespace Tests\Unit;

use App\Enums\StockDirection;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\RestaurantProfile;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class InventoryServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_sale_does_not_adjust_stock_when_inventory_is_disabled(): void
    {
        $user = User::factory()->waiter()->create();
        $product = Product::factory()->create([
            'track_inventory' => true,
            'stock_quantity' => '10.0000',
        ]);
        $item = OrderItem::factory()->create([
            'product_id' => $product->id,
            'quantity' => '2.0000',
            'added_by' => $user->id,
        ]);

        $this->app->make(InventoryService::class)->registerSale($item, $user);

        $this->assertSame('10.0000', $product->fresh()->stock_quantity);
        $this->assertSame(0, $product->fresh()->stockMovements()->count());
    }

    public function test_sale_decrements_stock_and_creates_movement(): void
    {
        RestaurantProfile::current()->update(['inventory_enabled' => true]);
        $user = User::factory()->waiter()->create();
        $product = Product::factory()->create([
            'track_inventory' => true,
            'stock_quantity' => '10.0000',
        ]);
        $item = OrderItem::factory()->create([
            'product_id' => $product->id,
            'quantity' => '2.0000',
            'added_by' => $user->id,
        ]);

        $this->app->make(InventoryService::class)->registerSale($item, $user);

        $this->assertSame('8.0000', $product->fresh()->stock_quantity);
        $movement = $product->fresh()->stockMovements()->first();
        $this->assertSame(StockDirection::Out, $movement->direction);
        $this->assertSame('8.0000', $movement->stock_after);
    }

    public function test_manual_adjustment_can_add_stock(): void
    {
        $user = User::factory()->admin()->create();
        $product = Product::factory()->create([
            'track_inventory' => true,
            'stock_quantity' => '3.0000',
        ]);

        $movement = $this->app->make(InventoryService::class)->adjust(
            $product,
            StockDirection::In,
            '5',
            'Compra',
            $user,
        );

        $this->assertSame('8.0000', $product->fresh()->stock_quantity);
        $this->assertSame('5.0000', $movement->quantity);
    }

    public function test_stock_can_go_negative_and_is_recorded(): void
    {
        $user = User::factory()->admin()->create();
        $product = Product::factory()->create([
            'track_inventory' => true,
            'stock_quantity' => '1.0000',
        ]);

        $this->app->make(InventoryService::class)->adjust(
            $product,
            StockDirection::Out,
            '3',
            'Ajuste',
            $user,
        );

        $this->assertSame('-2.0000', $product->fresh()->stock_quantity);
    }

    public function test_zero_quantity_is_rejected(): void
    {
        $user = User::factory()->admin()->create();
        $product = Product::factory()->create(['track_inventory' => true]);

        $this->expectException(RuntimeException::class);
        $this->app->make(InventoryService::class)->adjust($product, StockDirection::In, '0', 'Error', $user);
    }
}
