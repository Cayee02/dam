<?php

namespace Tests\Unit;

use App\Enums\AuditEvent;
use App\Enums\Currency;
use App\Enums\OrderItemStatus;
use App\Models\ExchangeRate;
use App\Models\Modifier;
use App\Models\ModifierGroup;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\PosOrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class PosOrderServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_add_item_saves_price_and_modifier_snapshots(): void
    {
        $user = User::factory()->waiter()->create();
        $product = Product::factory()->create([
            'name' => 'Bibimbap',
            'price' => '100.0000',
            'currency' => Currency::PYG,
        ]);
        $group = ModifierGroup::factory()->create(['max_selections' => 2]);
        $product->modifierGroups()->attach($group);
        $modifier = Modifier::factory()->for($group, 'group')->create([
            'name' => 'Extra picante',
            'price_adjustment' => '5.0000',
        ]);
        $order = Order::factory()->create([
            'currency' => Currency::PYG,
            'created_by' => $user->id,
        ]);

        $item = $this->app->make(PosOrderService::class)->addItem(
            $order,
            $product,
            '2',
            [$modifier->id],
            'Sin cebolla',
            $user,
            'es',
        );

        $this->assertSame('Bibimbap', $item->product_name);
        $this->assertSame('2.0000', $item->quantity);
        $this->assertSame('100.0000', $item->unit_price);
        $this->assertSame('Sin cebolla', $item->observation);
        $this->assertSame(OrderItemStatus::Draft, $item->status);
        $this->assertSame('Extra picante', $item->modifiers->first()->modifier_name);
        $this->assertSame('205.0000', $item->lineTotal());
        $this->assertDatabaseHas('audit_logs', ['event' => AuditEvent::OrderItemAdded->value]);
    }

    public function test_add_item_converts_product_currency_to_order_currency(): void
    {
        ExchangeRate::factory()->create([
            'from_currency' => Currency::USD,
            'to_currency' => Currency::PYG,
            'rate' => '7000.00000000',
        ]);

        $user = User::factory()->waiter()->create();
        $product = Product::factory()->create([
            'price' => '10.0000',
            'currency' => Currency::USD,
        ]);
        $order = Order::factory()->create([
            'currency' => Currency::PYG,
            'created_by' => $user->id,
        ]);

        $item = $this->app->make(PosOrderService::class)->addItem($order, $product, '1', [], null, $user);

        $this->assertSame('70000.0000', $item->unit_price);
        $this->assertSame(Currency::PYG, $item->currency);
    }

    public function test_only_draft_items_can_be_removed(): void
    {
        $user = User::factory()->waiter()->create();
        $item = OrderItem::factory()->create([
            'status' => OrderItemStatus::Sent,
            'added_by' => $user->id,
        ]);

        $this->expectException(RuntimeException::class);
        $this->app->make(PosOrderService::class)->removeItem($item, $user);
    }
}
