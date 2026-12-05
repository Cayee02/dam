<?php

namespace Tests\Feature;

use App\Enums\OrderItemStatus;
use App\Enums\PaymentStatus;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\RestaurantProfile;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\CancellationService;
use App\Services\RefundService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

/**
 * Cubre la Opción C del plan de mejoras: los servicios que mueven dinero o
 * stock deben bloquear la fila relevante dentro de su transacción, de modo
 * que un doble toque o un reintento de red no dupliquen el efecto aunque
 * ambas solicitudes lleguen casi al mismo tiempo.
 */
class ConcurrencySafetyTest extends TestCase
{
    use RefreshDatabase;

    public function test_cancelling_an_already_cancelled_item_never_returns_stock_twice(): void
    {
        $user = User::factory()->admin()->create();
        RestaurantProfile::current()->update(['inventory_enabled' => true]);
        $product = Product::factory()->create(['track_inventory' => true, 'stock_quantity' => '2.0000']);
        $item = OrderItem::factory()->create([
            'product_id' => $product->id,
            'status' => OrderItemStatus::Sent,
            'quantity' => '1.0000',
            'added_by' => $user->id,
        ]);

        $service = $this->app->make(CancellationService::class);
        $service->cancel($item->fresh(), 'Se cayó el plato', $user);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(__('refunds.already_cancelled'));

        try {
            // Simula una segunda solicitud (doble toque) sobre la misma línea.
            $service->cancel($item->fresh(), 'Se cayó el plato', $user);
        } finally {
            $this->assertSame(1, StockMovement::query()->count());
            $this->assertSame('3.0000', $product->fresh()->stock_quantity);
        }
    }

    public function test_refund_cannot_exceed_the_paid_amount_even_with_a_second_request(): void
    {
        $cashier = User::factory()->cashier()->create();
        $itemA = OrderItem::factory()->create([
            'status' => OrderItemStatus::Served,
            'unit_price' => '30000.0000',
            'added_by' => $cashier->id,
        ]);
        $itemB = OrderItem::factory()->create([
            'order_id' => $itemA->order_id,
            'status' => OrderItemStatus::Served,
            'unit_price' => '30000.0000',
            'added_by' => $cashier->id,
        ]);
        Payment::factory()->create([
            'order_id' => $itemA->order_id,
            'amount_base' => '50000.0000',
            'status' => PaymentStatus::Confirmed,
            'created_by' => $cashier->id,
        ]);

        $service = $this->app->make(RefundService::class);

        $service->refundItem($itemA->fresh(), 'Plato frío', $cashier);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(__('refunds.no_payments'));

        try {
            // El pago sólo cubría 50.000; ya se devolvieron 30.000, no
            // alcanza para los otros 30.000 aunque la solicitud llegue
            // "al mismo tiempo" que la primera.
            $service->refundItem($itemB->fresh(), 'Plato frío también', $cashier);
        } finally {
            $this->assertSame(1, $itemA->order->fresh()->refunds()->count());
        }
    }
}
