<?php

namespace Tests\Feature;

use App\Enums\OrderItemStatus;
use App\Models\DiningTable;
use App\Models\KitchenStation;
use App\Models\Product;
use App\Models\User;
use App\Services\KitchenService;
use App\Services\PosOrderService;
use App\Services\TableSessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PosKitchenTest extends TestCase
{
    use RefreshDatabase;

    public function test_waiter_can_send_new_items_to_kitchen_from_pos(): void
    {
        $user = User::factory()->waiter()->create();
        $this->actingAs($user);
        $station = KitchenStation::factory()->create(['code' => 'COC']);
        $session = $this->app->make(TableSessionService::class)
            ->open(DiningTable::factory()->create(), 2, $user);
        $order = $session->orders()->first();
        $product = Product::factory()->create([
            'name' => 'Bibimbap',
            'kitchen_station_id' => $station->id,
        ]);

        $this->app->make(PosOrderService::class)->addItem($order, $product, '1', [], null, $user);

        Livewire::test('pos.session')
            ->set('sessionId', $session->id)
            ->call('sendToKitchen')
            ->assertSet('status', __('kitchen.sent_message', ['count' => 1]));

        $this->assertSame(1, $order->kitchenTickets()->count());
        $this->assertSame(OrderItemStatus::Sent, $order->items()->first()->status);
    }

    public function test_sending_again_creates_only_one_new_ticket(): void
    {
        $user = User::factory()->waiter()->create();
        $this->actingAs($user);
        $station = KitchenStation::factory()->create(['code' => 'COC']);
        $session = $this->app->make(TableSessionService::class)
            ->open(DiningTable::factory()->create(), 2, $user);
        $order = $session->orders()->first();
        $product = Product::factory()->create(['kitchen_station_id' => $station->id]);
        $pos = $this->app->make(PosOrderService::class);
        $kitchen = $this->app->make(KitchenService::class);

        $pos->addItem($order, $product, '1', [], null, $user);
        $kitchen->send($order, $user);
        $pos->addItem($order, $product, '2', [], null, $user);

        Livewire::test('pos.session')
            ->set('sessionId', $session->id)
            ->call('sendToKitchen');

        $this->assertSame(2, $order->kitchenTickets()->count());
        $this->assertSame(1, $order->kitchenTickets()->latest('id')->first()->items()->count());
    }

    public function test_kds_shows_ticket_after_sending(): void
    {
        $user = User::factory()->waiter()->create();
        $this->actingAs($user);
        $station = KitchenStation::factory()->create(['code' => 'COC']);
        $session = $this->app->make(TableSessionService::class)
            ->open(DiningTable::factory()->create(['name' => 'Mesa 9', 'capacity' => 6]), 3, $user);
        $order = $session->orders()->first();
        $product = Product::factory()->create([
            'name' => 'Buldak',
            'kitchen_station_id' => $station->id,
        ]);

        $this->app->make(PosOrderService::class)->addItem($order, $product, '1', [], null, $user);
        $this->app->make(KitchenService::class)->send($order, $user);

        $this->actingAs(User::factory()->kitchen()->create())
            ->get(route('kitchen.board'))
            ->assertOk()
            ->assertSee('COC-001')
            ->assertSee('Buldak')
            ->assertSee('Mesa 9');
    }
}
