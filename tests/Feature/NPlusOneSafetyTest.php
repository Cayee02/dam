<?php

namespace Tests\Feature;

use App\Enums\OrderItemStatus;
use App\Models\DiningArea;
use App\Models\DiningTable;
use App\Models\KitchenStation;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\RestaurantProfile;
use App\Models\User;
use App\Services\KitchenService;
use App\Services\PosOrderService;
use App\Services\TableSessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Cubre la Opción D del plan de mejoras: Model::preventLazyLoading() está
 * activo en local/testing (AppServiceProvider), así que cualquier relación
 * accedida sin eager loading ya rompe la prueba correspondiente en toda la
 * suite. Este archivo, además, fija el número de consultas de las páginas
 * de mayor tráfico (mesas y cocina, sondeadas por cada mozo/cocinero) para
 * detectar si una futura relación agrega un N+1 sin que nadie la note.
 */
class NPlusOneSafetyTest extends TestCase
{
    use RefreshDatabase;

    public function test_pos_tables_grid_does_not_grow_queries_with_more_tables(): void
    {
        RestaurantProfile::current(); // la crea una sola vez, fuera de lo medido.
        $user = User::factory()->waiter()->create();
        $this->actingAs($user);
        $area = DiningArea::factory()->create();
        $station = KitchenStation::factory()->create();

        $product = Product::factory()->create(['kitchen_station_id' => $station->id]);
        $openTableWithOrder = function (DiningTable $table) use ($user, $product): void {
            $session = $this->app->make(TableSessionService::class)->open($table, 2, $user);
            $order = $session->orders()->first();
            $this->app->make(PosOrderService::class)->addItem($order, $product, '1', [], null, $user);
        };

        // Ambos escenarios abren mesa y pedido: lo único que crece es la
        // cantidad de mesas, no el "tipo" de datos presentes en cada una.
        DiningTable::factory()->count(3)->create(['dining_area_id' => $area->id])->each($openTableWithOrder);
        $queriesWithFew = $this->countQueriesFor(fn () => Livewire::test('pos.tables'));

        DiningTable::factory()->count(12)->create(['dining_area_id' => $area->id])->each($openTableWithOrder);
        $queriesWithMany = $this->countQueriesFor(fn () => Livewire::test('pos.tables'));

        $this->assertSame(
            $queriesWithFew,
            $queriesWithMany,
            'La grilla de mesas no debe hacer más consultas al crecer la cantidad de mesas/pedidos.',
        );
    }

    public function test_kitchen_board_does_not_grow_queries_with_more_tickets(): void
    {
        RestaurantProfile::current();
        $user = User::factory()->kitchen()->create();
        $this->actingAs($user);
        $station = KitchenStation::factory()->create(['code' => 'COC']);
        $product = Product::factory()->create(['kitchen_station_id' => $station->id]);
        $area = DiningArea::factory()->create();

        $this->sendTicket($product, $user, $area);
        $queriesWithFew = $this->countQueriesFor(fn () => Livewire::test('kitchen.board'));

        for ($i = 0; $i < 8; $i++) {
            $this->sendTicket($product, $user, $area);
        }
        $queriesWithMany = $this->countQueriesFor(fn () => Livewire::test('kitchen.board'));

        $this->assertSame(
            $queriesWithFew,
            $queriesWithMany,
            'El tablero de cocina no debe hacer más consultas al crecer la cantidad de comandas.',
        );
    }

    public function test_cash_checkout_does_not_grow_queries_with_more_payments(): void
    {
        RestaurantProfile::current();
        $cashier = User::factory()->cashier()->create();
        $this->actingAs($cashier);
        $method = PaymentMethod::factory()->create();
        $order = $this->orderWithItems($cashier);

        // Ambos escenarios parten con al menos un pago: lo que crece es la
        // cantidad de pagos, no si existe o no el bloque de pagos/reembolsos.
        Payment::factory()->create([
            'order_id' => $order->id,
            'payment_method_id' => $method->id,
            'amount' => '1.0000',
            'amount_base' => '1.0000',
            'created_by' => $cashier->id,
        ]);

        $queriesWithFew = $this->countQueriesFor(fn () => Livewire::test('cash.checkout')->set('orderId', $order->id));

        for ($i = 0; $i < 5; $i++) {
            Payment::factory()->create([
                'order_id' => $order->id,
                'payment_method_id' => $method->id,
                'amount' => '1.0000',
                'amount_base' => '1.0000',
                'created_by' => $cashier->id,
            ]);
        }
        $queriesWithMany = $this->countQueriesFor(fn () => Livewire::test('cash.checkout')->set('orderId', $order->id));

        $this->assertSame(
            $queriesWithFew,
            $queriesWithMany,
            'El cobro no debe hacer más consultas al crecer la cantidad de pagos de la cuenta.',
        );
    }

    private function countQueriesFor(\Closure $callback): int
    {
        $count = 0;
        $log = [];
        DB::listen(function ($query) use (&$count, &$log): void {
            $count++;
            $log[] = $query->sql;
        });

        $callback();

        if (getenv('DEBUG_QUERIES')) {
            fwrite(STDERR, implode("\n", $log)."\n---\n");
        }

        return $count;
    }

    private function sendTicket(Product $product, User $user, DiningArea $area): void
    {
        $table = DiningTable::factory()->create(['dining_area_id' => $area->id]);
        $session = $this->app->make(TableSessionService::class)->open($table, 2, $user);
        $order = $session->orders()->first();
        $item = $this->app->make(PosOrderService::class)->addItem($order, $product, '1', [], null, $user);
        $this->assertSame(OrderItemStatus::Draft, $item->status);
        $this->app->make(KitchenService::class)->send($order, $user);
    }

    private function orderWithItems(User $user): Order
    {
        $order = Order::factory()->create(['created_by' => $user->id]);
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'quantity' => '1.0000',
            'unit_price' => '100.0000',
            'added_by' => $user->id,
        ]);

        return $order;
    }
}
