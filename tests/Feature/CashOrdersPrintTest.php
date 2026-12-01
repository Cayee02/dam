<?php

namespace Tests\Feature;

use App\Enums\Currency;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\RestaurantProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CashOrdersPrintTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{user: User, order: Order, product: Product, payment: Payment} */
    private function settledOrder(): array
    {
        $user = User::factory()->cashier()->create();
        $this->actingAs($user);

        $order = Order::factory()->create([
            'status' => OrderStatus::Paid,
            'currency' => Currency::PYG,
            'created_by' => $user->id,
        ]);

        $product = Product::factory()->create(['name' => 'Bibimbap']);
        $product->syncTranslations(['name' => ['es' => 'Bibimbap', 'ko' => '비빔밥']]);

        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => '1.0000',
            'unit_price' => '45000.0000',
            'added_by' => $user->id,
        ]);

        $payment = Payment::factory()->create([
            'order_id' => $order->id,
            'currency' => Currency::PYG,
            'amount' => '45000.0000',
            'amount_base' => '45000.0000',
            'created_by' => $user->id,
            'confirmed_at' => now(),
        ]);

        return compact('user', 'order', 'product', 'payment');
    }

    public function test_settled_order_shows_receipt_and_purchase_ticket_actions(): void
    {
        ['order' => $order] = $this->settledOrder();

        $this->get(route('cash.orders'))
            ->assertOk()
            ->assertSee(__('cash.orders.settled'))
            ->assertSee(route('cash.payment.receipt', $order->payments->first()), false)
            ->assertSee(route('cash.order.ticket', $order), false)
            ->assertSee(__('cash.orders.payment_receipt'))
            ->assertSee(__('cash.orders.purchase_ticket'));
    }

    public function test_pending_order_only_offers_checkout(): void
    {
        $user = User::factory()->cashier()->create();
        $this->actingAs($user);

        $order = Order::factory()->create([
            'status' => OrderStatus::Open,
            'currency' => Currency::PYG,
            'created_by' => $user->id,
        ]);
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'quantity' => '1.0000',
            'unit_price' => '20000.0000',
        ]);

        $this->get(route('cash.orders'))
            ->assertOk()
            ->assertSee(__('cash.orders.pending'))
            ->assertSee(route('cash.checkout', $order), false)
            ->assertDontSee(__('cash.orders.purchase_ticket'));
    }

    public function test_purchase_ticket_is_bilingual_and_respects_print_settings(): void
    {
        $fixture = $this->settledOrder();

        $profile = RestaurantProfile::current();
        $profile->update([
            'sales_print_settings' => array_merge($profile->salesPrintSettings(), [
                'paper' => '58',
                'copies' => 2,
                'auto_print' => false,
                'sku' => true,
            ]),
        ]);

        $html = $this->get(route('cash.order.ticket', $fixture['order']))
            ->assertOk()
            ->assertSee('size: 58mm auto', false)
            ->assertSee('Bibimbap / 비빔밥')
            ->assertSee('CUENTA SALDADA / 결제 완료')
            ->assertSee('P-'.$fixture['product']->id)
            ->assertSee(__('order_ticket.paid'))
            ->getContent();

        $this->assertSame(2, substr_count($html, 'class="print-copy"'));
    }

    public function test_purchase_ticket_cannot_be_printed_before_settling(): void
    {
        $user = User::factory()->cashier()->create();
        $this->actingAs($user);

        $order = Order::factory()->create([
            'status' => OrderStatus::Open,
            'currency' => Currency::PYG,
            'created_by' => $user->id,
        ]);
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'quantity' => '1.0000',
            'unit_price' => '10000.0000',
        ]);

        $this->get(route('cash.order.ticket', $order))->assertForbidden();
    }
}
