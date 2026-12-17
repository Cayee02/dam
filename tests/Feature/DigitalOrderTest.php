<?php

namespace Tests\Feature;

use App\Enums\Currency;
use App\Enums\DigitalOrderStatus;
use App\Enums\OrderItemStatus;
use App\Enums\OrderSource;
use App\Models\Category;
use App\Models\DiningTable;
use App\Models\ExchangeRate;
use App\Models\KitchenStation;
use App\Models\KitchenTicket;
use App\Models\Modifier;
use App\Models\ModifierGroup;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\RestaurantProfile;
use App\Models\User;
use App\Services\CustomerPortalService;
use App\Services\DigitalCartService;
use App\Services\DigitalOrderService;
use App\Services\TableQrService;
use App\Services\TableSessionService;
use Database\Seeders\KitchenStationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DigitalOrderTest extends TestCase
{
    use RefreshDatabase;

    private array $fixture;

    private function fixture(): array
    {
        if (isset($this->fixture)) {
            return $this->fixture;
        }

        $this->seed(KitchenStationSeeder::class);
        $station = KitchenStation::query()->firstOrFail();

        $admin = User::factory()->admin()->create();
        $table = DiningTable::factory()->create(['name' => 'M1']);
        $session = $this->app->make(TableSessionService::class)->open($table, 2, $admin);
        $qr = $this->app->make(TableQrService::class)->generate($table, $admin);

        $category = Category::factory()->create(['name' => 'Principales']);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Bibimbap',
            'price' => '45000.0000',
            'kitchen_station_id' => $station->id,
            'is_available' => true,
        ]);

        $group = ModifierGroup::factory()->create(['max_selections' => 1]);
        $product->modifierGroups()->attach($group);
        $modifier = Modifier::factory()->for($group, 'group')->create([
            'name' => 'Extra salsa',
            'price_adjustment' => '5000.0000',
        ]);

        $customer = $this->app->make(CustomerPortalService::class)->touchCustomerSession($qr)['session'];

        return $this->fixture = compact('admin', 'table', 'session', 'qr', 'product', 'modifier', 'customer');
    }

    public function test_cart_prices_are_calculated_from_the_catalog(): void
    {
        $fixture = $this->fixture();

        $this->app->make(DigitalCartService::class)->add(
            $fixture['customer'],
            $fixture['product']->id,
            2,
            [$fixture['modifier']->modifier_group_id => [$fixture['modifier']->id]],
            'Sin cebolla',
        );

        $lines = $this->app->make(DigitalCartService::class)->detailed($fixture['customer']);

        $this->assertCount(1, $lines);
        $this->assertSame('50000.0000', $lines[0]['unit_price']);
        $this->assertSame('100000.0000', $lines[0]['line_total']);
        $this->assertSame('Extra salsa', $lines[0]['modifier_names'][0]);
    }

    public function test_digital_order_does_not_create_a_payment_and_is_pending_confirmation(): void
    {
        $fixture = $this->fixture();

        $this->app->make(DigitalCartService::class)->add($fixture['customer'], $fixture['product']->id, 1);
        $order = $this->app->make(DigitalOrderService::class)->submit($fixture['customer']);

        $this->assertSame(OrderSource::Digital, $order->source);
        $this->assertSame(DigitalOrderStatus::PendingConfirmation, $order->digital_status);
        $this->assertSame('45000.0000', $order->fresh()->total());
        $this->assertSame('45000.0000', $order->fresh('payments.refunds')->balance());
        $this->assertSame(0, Payment::query()->count());
        $this->assertSame(0, KitchenTicket::query()->count());
        $this->assertSame(OrderItemStatus::Draft, $order->items()->first()->status);
    }

    public function test_duplicate_submission_reuses_the_same_order(): void
    {
        $fixture = $this->fixture();
        $cart = $this->app->make(DigitalCartService::class);
        $service = $this->app->make(DigitalOrderService::class);

        $cart->add($fixture['customer'], $fixture['product']->id, 1);
        $first = $service->submit($fixture['customer']);

        $cart->add($fixture['customer'], $fixture['product']->id, 1);
        $second = $service->submit($fixture['customer']);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, Order::query()->count());
        $this->assertSame(1, $first->items()->count());
    }

    public function test_staff_can_confirm_a_pending_digital_order(): void
    {
        $fixture = $this->fixture();
        $this->actingAs($fixture['admin']);

        $this->app->make(DigitalCartService::class)->add($fixture['customer'], $fixture['product']->id, 1);
        $order = $this->app->make(DigitalOrderService::class)->submit($fixture['customer']);

        $confirmed = $this->app->make(DigitalOrderService::class)->confirm($order);

        $this->assertSame(DigitalOrderStatus::Confirmed, $confirmed->digital_status);
        $this->assertSame(1, KitchenTicket::query()->count());
        $this->assertSame(OrderItemStatus::Sent, $order->items()->first()->status);
    }

    public function test_direct_modality_sends_to_kitchen_immediately(): void
    {
        $fixture = $this->fixture();
        $profile = RestaurantProfile::current();
        $profile->update([
            'smart_dining_settings' => array_merge($profile->smartDiningSettings(), [
                'order_modality' => 'direct',
            ]),
        ]);

        $this->app->make(DigitalCartService::class)->add($fixture['customer'], $fixture['product']->id, 1);
        $order = $this->app->make(DigitalOrderService::class)->submit($fixture['customer']);

        $this->assertSame(DigitalOrderStatus::Confirmed, $order->digital_status);
        $this->assertSame(1, KitchenTicket::query()->count());
        $this->assertSame(0, Payment::query()->count());
    }

    public function test_customer_can_see_consumption_and_totals_in_three_currencies(): void
    {
        $fixture = $this->fixture();

        ExchangeRate::factory()->create([
            'from_currency' => Currency::USD,
            'to_currency' => Currency::PYG,
            'rate' => '7000.00000000',
            'effective_at' => now(),
        ]);
        ExchangeRate::factory()->create([
            'from_currency' => Currency::BRL,
            'to_currency' => Currency::PYG,
            'rate' => '1300.00000000',
            'effective_at' => now(),
        ]);

        $this->app->make(DigitalCartService::class)->add($fixture['customer'], $fixture['product']->id, 1);
        $this->app->make(DigitalOrderService::class)->submit($fixture['customer']);

        $this->get(route('portal.bill', $fixture['qr']->token))
            ->assertOk()
            ->assertSee(__('portal.bill.title'))
            ->assertSee('Bibimbap')
            ->assertSee('Gs. 45.000')
            ->assertSee('USD')
            ->assertSee('R$');
    }

    public function test_portal_bill_renders_with_multiple_items_and_a_modifier(): void
    {
        // Dos líneas en el carrito (una con adicional): una sola fila no
        // ejerce la protección contra carga perezosa de Eloquent, así que
        // la prueba original con un solo artículo nunca detectó que
        // faltaba `items.modifiers` al calcular el total de la cuenta.
        $fixture = $this->fixture();
        $otherProduct = Product::factory()->create(['price' => '20000.0000', 'is_available' => true]);

        $cart = $this->app->make(DigitalCartService::class);
        $cart->add($fixture['customer'], $fixture['product']->id, 1, [$fixture['modifier']->id]);
        $cart->add($fixture['customer'], $otherProduct->id, 1);

        $this->app->make(DigitalOrderService::class)->submit($fixture['customer']);

        $this->get(route('portal.bill', $fixture['qr']->token))
            ->assertOk()
            ->assertSee(__('portal.bill.title'));
    }

    public function test_portal_menu_renders_with_multiple_products_categories_and_modifier_groups(): void
    {
        // Dos productos en categorías distintas y un producto con dos
        // grupos de adicionales: una sola fila no ejerce la detección de
        // carga perezosa prohibida sobre las traducciones de categoría y
        // grupo (ver ReportsTest para la misma nota).
        $fixture = $this->fixture();
        $otherCategory = Category::factory()->create(['name' => 'Bebidas']);
        Product::factory()->create(['category_id' => $otherCategory->id, 'is_available' => true]);

        $groupB = ModifierGroup::factory()->create(['max_selections' => 1]);
        $groupB->syncTranslations(['name' => ['en' => 'Toppings']]);
        $fixture['product']->modifierGroups()->attach($groupB);
        Modifier::factory()->for($groupB, 'group')->create(['name' => 'Huevo frito']);

        $this->get(route('portal.menu', $fixture['qr']->token))->assertOk();

        Livewire::test('portal.menu', ['token' => $fixture['qr']->token])
            ->call('openOptions', $fixture['product']->id)
            ->assertSee('Extra salsa')
            ->assertSee('Huevo frito');
    }

    public function test_customer_can_review_cart_and_status(): void
    {
        $fixture = $this->fixture();
        $cart = $this->app->make(DigitalCartService::class);
        $cart->add($fixture['customer'], $fixture['product']->id, 2);

        $this->get(route('portal.menu', $fixture['qr']->token))
            ->assertOk()
            ->assertSee('lr-portal-cart-bar', false)
            ->assertSee('Bibimbap');

        $this->get(route('portal.cart', $fixture['qr']->token))
            ->assertOk()
            ->assertSee(__('portal.cart.title'))
            ->assertSee('Gs. 90.000');

        $order = $this->app->make(DigitalOrderService::class)->submit($fixture['customer']);

        $this->get(route('portal.status', ['token' => $fixture['qr']->token, 'order' => $order->id]))
            ->assertOk()
            ->assertSee(__('portal.status.title'))
            ->assertSee('Bibimbap');
    }
}
