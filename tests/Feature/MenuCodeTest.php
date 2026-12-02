<?php

namespace Tests\Feature;

use App\Models\Category;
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

class MenuCodeTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_saves_a_menu_code_and_it_must_be_unique(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $category = Category::factory()->create();
        Product::factory()->create(['category_id' => $category->id, 'menu_code' => '20']);

        $form = Livewire::test('catalog.products')
            ->call('create')
            ->set('category_id', (string) $category->id)
            ->set('names.es', 'Bulgogi')
            ->set('price', '30000')
            ->set('menu_code', '20')
            ->call('save')
            ->assertHasErrors('menu_code');

        $form->set('menu_code', '20b')->call('save')->assertHasNoErrors();

        $this->assertSame('20B', Product::query()->where('name', 'Bulgogi')->value('menu_code'));
    }

    public function test_pos_search_finds_products_by_menu_code(): void
    {
        $user = User::factory()->waiter()->create();
        $this->actingAs($user);
        $session = $this->app->make(TableSessionService::class)
            ->open(DiningTable::factory()->create(), 2, $user);
        Product::factory()->create(['name' => 'Bibimbap', 'menu_code' => '20']);
        Product::factory()->create(['name' => 'Kimchi', 'menu_code' => '31']);

        Livewire::test('pos.session')
            ->set('sessionId', $session->id)
            ->set('search', '20')
            ->assertSee('Bibimbap')
            ->assertDontSee('Kimchi');
    }

    public function test_editing_a_product_keeps_its_own_code(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $product = Product::factory()->create(['menu_code' => '7']);

        Livewire::test('catalog.products')
            ->call('edit', $product->id)
            ->assertSet('menu_code', '7')
            ->call('save')
            ->assertHasNoErrors();
    }

    public function test_code_is_snapshotted_on_order_and_kitchen_ticket(): void
    {
        $user = User::factory()->waiter()->create();
        $this->actingAs($user);
        $station = KitchenStation::factory()->create(['code' => 'COC']);
        $session = $this->app->make(TableSessionService::class)
            ->open(DiningTable::factory()->create(), 2, $user);
        $order = $session->orders()->first();
        $product = Product::factory()->create([
            'name' => 'Bibimbap',
            'menu_code' => '20',
            'kitchen_station_id' => $station->id,
        ]);

        $this->app->make(PosOrderService::class)->addItem($order, $product, '1', [], null, $user);
        $this->app->make(KitchenService::class)->send($order, $user);
        $product->update(['menu_code' => '99']);

        $ticket = $order->kitchenTickets()->firstOrFail();

        $this->assertSame('20', $order->items()->first()->menu_code);
        $this->assertSame('20', $ticket->items()->first()->menu_code);

        $this->actingAs(User::factory()->kitchen()->create());

        $this->get(route('kitchen.ticket.print', $ticket))
            ->assertOk()
            ->assertSee('[N.º de carta / 메뉴 번호 20]');
        $this->get(route('kitchen.board'))->assertOk()->assertSee('#20', false);
    }
}
