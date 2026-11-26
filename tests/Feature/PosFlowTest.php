<?php

namespace Tests\Feature;

use App\Enums\Currency;
use App\Enums\OrderItemStatus;
use App\Enums\TableSessionStatus;
use App\Models\Category;
use App\Models\DiningTable;
use App\Models\Modifier;
use App\Models\ModifierGroup;
use App\Models\Product;
use App\Models\TableSession;
use App\Models\User;
use App\Services\TableSessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PosFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_waiter_can_open_table_from_pos_and_go_to_ticket(): void
    {
        $waiter = User::factory()->waiter()->create();
        $this->actingAs($waiter);
        $table = DiningTable::factory()->create(['capacity' => 4]);

        Livewire::test('pos.tables')
            ->call('startOpen', $table->id)
            ->set('guests', 3)
            ->call('confirmOpen')
            ->assertRedirect(route('pos.session', TableSession::first()->id));

        $session = TableSession::first();

        $this->assertSame(3, $session->guest_count);
        $this->assertSame(TableSessionStatus::Open, $session->status);
        $this->assertSame('occupied', $table->fresh()->status()->value);
    }

    public function test_product_without_modifiers_is_added_with_one_tap(): void
    {
        $waiter = User::factory()->waiter()->create();
        $this->actingAs($waiter);
        $session = $this->openSession($waiter);
        $product = Product::factory()->create([
            'name' => 'Bibimbap',
            'price' => '45000.0000',
            'currency' => Currency::PYG,
        ]);

        Livewire::test('pos.session')
            ->set('sessionId', $session->id)
            ->call('chooseProduct', $product->id)
            ->assertSet('showOptions', false);

        $item = $session->orders()->first()->items()->first();

        $this->assertSame('Bibimbap', $item->product_name);
        $this->assertSame(OrderItemStatus::Draft, $item->status);
        $this->assertSame('45000.0000', $session->orders()->first()->total());
        $this->assertNotNull($item->added_at);
    }

    public function test_product_with_modifiers_uses_options_panel(): void
    {
        $waiter = User::factory()->waiter()->create();
        $this->actingAs($waiter);
        $session = $this->openSession($waiter);
        $product = Product::factory()->create(['price' => '100.0000']);
        $group = ModifierGroup::factory()->create(['max_selections' => 1]);
        $product->modifierGroups()->attach($group);
        $modifier = Modifier::factory()->for($group, 'group')->create([
            'name' => 'Extra salsa',
            'price_adjustment' => '5.0000',
        ]);

        Livewire::test('pos.session')
            ->set('sessionId', $session->id)
            ->call('chooseProduct', $product->id)
            ->assertSet('showOptions', true)
            ->call('toggleModifier', $group->id, $modifier->id)
            ->set('quantity', '2')
            ->call('addQuickNote', 'no_onion')
            ->call('addItem')
            ->assertSet('showOptions', false);

        $item = $session->orders()->first()->items()->first();

        $this->assertSame('2.0000', $item->quantity);
        $this->assertSame('Extra salsa', $item->modifiers->first()->modifier_name);
        $this->assertStringContainsString('Sin cebolla', $item->observation);
        $this->assertSame('205.0000', $item->lineTotal());
    }

    public function test_draft_item_can_be_removed_from_ticket(): void
    {
        $waiter = User::factory()->waiter()->create();
        $this->actingAs($waiter);
        $session = $this->openSession($waiter);
        $product = Product::factory()->create();

        $component = Livewire::test('pos.session')
            ->set('sessionId', $session->id)
            ->call('chooseProduct', $product->id);

        $item = $session->orders()->first()->items()->first();

        $component->call('startCancel', $item->id)
            ->set('cancelReason', 'Cliente se arrepintió')
            ->call('removeItem', $item->id);

        $this->assertSame(OrderItemStatus::Cancelled, $item->fresh()->status);
        $this->assertSame(0, $session->orders()->first()->items()->where('status', 'draft')->count());
    }

    public function test_bill_can_be_requested_from_pos(): void
    {
        $waiter = User::factory()->waiter()->create();
        $this->actingAs($waiter);
        $session = $this->openSession($waiter);

        Livewire::test('pos.session')
            ->set('sessionId', $session->id)
            ->call('requestBill');

        $this->assertSame(TableSessionStatus::BillRequested, $session->fresh()->status);
    }

    public function test_session_page_renders_ticket_and_catalog_in_korean(): void
    {
        $waiter = User::factory()->waiter()->create();
        $this->actingAs($waiter);
        $session = $this->openSession($waiter);
        $category = Category::factory()->create(['name' => 'Principales']);
        $category->syncTranslations(['name' => ['ko' => '메인']]);
        Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Bibimbap',
        ])->syncTranslations(['name' => ['ko' => '비빔밥']]);

        $this->withSession(['locale' => 'ko'])
            ->get(route('pos.session', $session->id))
            ->assertOk()
            ->assertSee('비빔밥')
            ->assertSee('메인')
            ->assertSee(__('pos.ticket', [], 'ko'));
    }

    private function openSession(User $user): TableSession
    {
        $table = DiningTable::factory()->create();

        return $this->app->make(TableSessionService::class)->open($table, 2, $user);
    }
}
