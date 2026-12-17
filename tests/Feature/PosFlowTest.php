<?php

namespace Tests\Feature;

use App\Enums\Currency;
use App\Enums\OrderItemStatus;
use App\Enums\PrinterDriver;
use App\Enums\PrinterKind;
use App\Enums\TableSessionStatus;
use App\Models\Category;
use App\Models\DiningTable;
use App\Models\Modifier;
use App\Models\ModifierGroup;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemModifier;
use App\Models\PaymentMethod;
use App\Models\Precheck;
use App\Models\Printer;
use App\Models\PrintJob;
use App\Models\Product;
use App\Models\TableSession;
use App\Models\User;
use App\Services\TableSessionService;
use Database\Seeders\PaymentMethodSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PosFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_table_picker_has_premium_summary_and_large_actions(): void
    {
        DiningTable::factory()->create(['name' => 'Mesa 7']);

        $this->actingAs(User::factory()->waiter()->create())
            ->get(route('pos.tables'))
            ->assertOk()
            ->assertSee('lr-pos-summary', false)
            ->assertSee('lr-table-card__primary', false)
            ->assertSee(__('dining.actions.open'));
    }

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

    public function test_added_item_appears_in_the_ticket_on_the_same_request(): void
    {
        $waiter = User::factory()->waiter()->create();
        $this->actingAs($waiter);
        $session = $this->openSession($waiter);
        $product = Product::factory()->create(['price' => '45000.0000']);

        $component = Livewire::test('pos.session')
            ->set('sessionId', $session->id);

        $before = substr_count($component->html(), $product->name);

        $component->call('chooseProduct', $product->id);

        $this->assertGreaterThan($before, substr_count($component->html(), $product->name));
        $this->assertSame('45000.0000', $session->orders()->first()->total());
    }

    public function test_adding_a_product_shows_confirmation_feedback(): void
    {
        $waiter = User::factory()->waiter()->create();
        $this->actingAs($waiter);
        $session = $this->openSession($waiter);
        $product = Product::factory()->create(['price' => '45000.0000']);

        Livewire::test('pos.session')
            ->set('sessionId', $session->id)
            ->assertSee('data-quick-add', false)
            ->call('chooseProduct', $product->id)
            ->assertDispatched('toast', message: __('pos.add').': '.$product->translate('name', app()->getLocale()), type: 'success')
            ->assertSet('showOptions', false);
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

    public function test_options_panel_renders_with_multiple_modifier_groups(): void
    {
        // Dos grupos de adicionales (con dos adicionales cada uno) para que
        // las colecciones tengan más de una fila y ejerzan de verdad la
        // detección de carga perezosa prohibida sobre las traducciones.
        $waiter = User::factory()->waiter()->create();
        $this->actingAs($waiter);
        $session = $this->openSession($waiter);
        $product = Product::factory()->create();

        $groupA = ModifierGroup::factory()->create(['max_selections' => 1]);
        $groupA->syncTranslations(['name' => ['en' => 'Spice level']]);
        $groupB = ModifierGroup::factory()->create(['max_selections' => 2]);
        $groupB->syncTranslations(['name' => ['en' => 'Sauces']]);
        $product->modifierGroups()->attach([$groupA->id, $groupB->id]);

        Modifier::factory()->for($groupA, 'group')->create(['name' => 'Suave']);
        Modifier::factory()->for($groupA, 'group')->create(['name' => 'Picante']);
        Modifier::factory()->for($groupB, 'group')->create(['name' => 'Soja']);
        Modifier::factory()->for($groupB, 'group')->create(['name' => 'Picante extra']);

        Livewire::test('pos.session')
            ->set('sessionId', $session->id)
            ->call('chooseProduct', $product->id)
            ->assertSet('showOptions', true)
            ->assertSee('Suave')
            ->assertSee('Soja');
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

        $component->call('removeItem', $item->id);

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

    public function test_waiter_can_print_a_precheck_from_pos(): void
    {
        $waiter = User::factory()->waiter()->create();
        $this->actingAs($waiter);
        $session = $this->openSession($waiter);
        $product = Product::factory()->create();

        Livewire::test('pos.session')
            ->set('sessionId', $session->id)
            ->call('chooseProduct', $product->id)
            ->call('printPrecheck');

        $this->assertSame(1, Precheck::query()->count());
    }

    public function test_kitchen_cannot_open_precheck_print(): void
    {
        $this->actingAs(User::factory()->kitchen()->create());

        $precheck = Precheck::factory()->create();

        $this->get(route('cash.precheck.print', $precheck))->assertForbidden();
    }

    public function test_admin_can_open_quick_payment_modal_from_pos(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        $session = $this->openSession($admin);

        Livewire::test('pos.session', ['sessionId' => $session->id])
            ->assertSet('showPaymentModal', false)
            ->call('openPaymentModal')
            ->assertSet('showPaymentModal', true)
            ->assertSee('lr-quick-pay', false);
    }

    public function test_waiter_cannot_open_quick_payment_modal(): void
    {
        $waiter = User::factory()->waiter()->create();
        $this->actingAs($waiter);
        $session = $this->openSession($waiter);

        Livewire::test('pos.session', ['sessionId' => $session->id])
            ->call('openPaymentModal')
            ->assertSet('showPaymentModal', false)
            ->assertDontSee('lr-quick-pay', false);
    }

    public function test_draft_item_can_be_edited_with_observation_and_extras(): void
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
            ->call('addItem')
            ->assertSee('lr-ticket-line__actions', false);

        $item = $session->orders()->first()->items()->first();

        Livewire::test('pos.session')
            ->set('sessionId', $session->id)
            ->call('startEditItem', $item->id)
            ->call('toggleEditModifier', $group->id, $modifier->id)
            ->set('editObservation', 'Sin cebolla')
            ->call('saveEditItem')
            ->assertSet('status', __('pos.item_updated'));

        $this->assertSame('Sin cebolla', $item->fresh()->observation);
        $this->assertSame('Extra salsa', $item->fresh()->modifiers->first()->modifier_name);
    }

    public function test_cancelling_a_sent_item_notifies_the_kitchen(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        Printer::query()->create([
            'name' => 'Cocina',
            'kind' => PrinterKind::Kitchen,
            'driver' => PrinterDriver::Browser,
            'is_active' => true,
            'created_by' => $admin->id,
        ]);

        $session = $this->openSession($admin);
        $product = Product::factory()->create();
        $order = $session->orders()->first();

        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'status' => OrderItemStatus::Sent,
            'added_by' => $admin->id,
        ]);

        $item = $order->items()->first();

        Livewire::test('pos.session')
            ->set('sessionId', $session->id)
            ->call('removeItem', $item->id)
            ->assertSet('status', __('refunds.cancelled'));

        $this->assertSame(1, PrintJob::query()->where('type', 'kitchen_cancel')->count());
        $this->assertSame(OrderItemStatus::Cancelled, $item->fresh()->status);
    }

    public function test_quick_payment_modal_registers_cash_and_notifies_the_pos(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        $this->seed(PaymentMethodSeeder::class);
        $method = PaymentMethod::query()->where('code', 'efectivo')->firstOrFail();

        Livewire::test('cash.index')
            ->set('opening.PYG', '100000')
            ->call('openSession');

        $order = Order::factory()->create(['currency' => Currency::PYG, 'created_by' => $admin->id]);
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'quantity' => '1.0000',
            'unit_price' => '50000',
            'added_by' => $admin->id,
        ]);

        Livewire::test('pos.quick-payment', ['orderId' => $order->id])
            ->call('selectMethod', $method->id)
            ->set('cashAmounts.PYG', '50000')
            ->call('pay')
            ->assertDispatched('quick-payment-completed')
            ->assertSet('status', __('pos.payment_registered'));

        $this->assertSame('0.0000', $order->fresh('payments.refunds')->balance());
    }

    public function test_quick_payment_modal_renders_with_multiple_items_and_a_modifier(): void
    {
        // Mismo caso que en CashFlowTest: dos artículos (uno con
        // adicional) para ejercer de verdad la protección contra carga
        // perezosa sobre items.modifiers.
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $order = Order::factory()->create(['currency' => Currency::PYG, 'created_by' => $admin->id]);
        $firstItem = OrderItem::factory()->create([
            'order_id' => $order->id,
            'quantity' => '1.0000',
            'unit_price' => '30000',
            'added_by' => $admin->id,
        ]);
        OrderItemModifier::query()->create([
            'order_item_id' => $firstItem->id,
            'modifier_id' => null,
            'modifier_name' => 'Extra salsa',
            'price_adjustment' => '2000.0000',
        ]);
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'quantity' => '1.0000',
            'unit_price' => '20000',
            'added_by' => $admin->id,
        ]);

        Livewire::test('pos.quick-payment', ['orderId' => $order->id])
            ->assertSee($order->currency->format('52000', app()->getLocale()));
    }

    public function test_ticket_actions_are_compact_and_mini_ticket_tracks_the_order(): void
    {
        $waiter = User::factory()->waiter()->create();
        $this->actingAs($waiter);
        $session = $this->openSession($waiter);
        $product = Product::factory()->create([
            'name' => 'Wagyu 200 g',
            'price' => '175000.0000',
            'currency' => Currency::PYG,
        ]);

        Livewire::test('pos.session')
            ->set('sessionId', $session->id)
            ->call('chooseProduct', $product->id)
            ->assertSee('lr-pos-mini-ticket', false)
            ->assertSee('Wagyu 200 g')
            ->assertSee('lr-pos-total', false)
            ->assertSee('lr-pos-quick', false)
            ->assertDontSee('form-select-sm', false);
    }

    public function test_merge_lists_other_open_tables_as_tappable_options(): void
    {
        $waiter = User::factory()->waiter()->create();
        $this->actingAs($waiter);
        $service = $this->app->make(TableSessionService::class);
        $t1 = DiningTable::factory()->create(['name' => 'Mesa 1']);
        $t2 = DiningTable::factory()->create(['name' => 'Mesa 2']);
        $s1 = $service->open($t1, 2, $waiter);
        $s2 = $service->open($t2, 2, $waiter);

        Livewire::test('pos.tables')
            ->call('startMerge', $s1->id)
            ->assertSee('lr-merge-picker', false)
            ->assertSee('Mesa 2')
            ->call('mergeInto', $s2->id);

        $this->assertSame(TableSessionStatus::Closed, $s1->fresh()->status);
        $this->assertSame(4, $s2->fresh()->guest_count);
    }

    public function test_merge_shows_empty_state_without_other_open_tables(): void
    {
        $waiter = User::factory()->waiter()->create();
        $this->actingAs($waiter);
        $session = $this->openSession($waiter);
        DiningTable::factory()->create();

        Livewire::test('pos.tables')
            ->call('startMerge', $session->id)
            ->assertSee(__('dining.merge.no_candidates'));
    }

    private function openSession(User $user): TableSession
    {
        $table = DiningTable::factory()->create();

        return $this->app->make(TableSessionService::class)->open($table, 2, $user);
    }
}
