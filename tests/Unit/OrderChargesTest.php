<?php

namespace Tests\Unit;

use App\Enums\ChargeType;
use App\Enums\Currency;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderChargesTest extends TestCase
{
    use RefreshDatabase;

    public function test_service_charge_is_calculated_on_subtotal_and_discount_after(): void
    {
        $order = $this->orderWithSubtotal('100000', [
            'service_charge_type' => ChargeType::Percentage,
            'service_charge_value' => '10',
            'discount_type' => ChargeType::Fixed,
            'discount_value' => '5000',
        ]);

        $this->assertSame('100000.0000', $order->subtotal());
        $this->assertSame('10000.0000', $order->serviceChargeAmount());
        $this->assertSame('5000.0000', $order->discountAmount());
        $this->assertSame('105000.0000', $order->total());
    }

    public function test_percentage_discount_applies_after_service_charge(): void
    {
        $order = $this->orderWithSubtotal('100000', [
            'service_charge_type' => ChargeType::Percentage,
            'service_charge_value' => '10',
            'discount_type' => ChargeType::Percentage,
            'discount_value' => '10',
        ]);

        // base for discount = subtotal + service = 110000; 10% = 11000.
        $this->assertSame('11000.0000', $order->discountAmount());
        $this->assertSame('99000.0000', $order->total());
    }

    public function test_discount_never_exceeds_the_billable_amount(): void
    {
        $order = $this->orderWithSubtotal('10000', [
            'discount_type' => ChargeType::Fixed,
            'discount_value' => '999999',
        ]);

        $this->assertSame('10000.0000', $order->discountAmount());
        $this->assertSame('0.0000', $order->total());
    }

    public function test_without_service_charge_or_discount_total_equals_subtotal(): void
    {
        $order = $this->orderWithSubtotal('42000', []);

        $this->assertFalse($order->hasServiceCharge());
        $this->assertFalse($order->hasDiscount());
        $this->assertSame('42000.0000', $order->total());
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function orderWithSubtotal(string $subtotal, array $attributes): Order
    {
        $user = User::factory()->admin()->create();

        $order = Order::factory()->create(array_merge([
            'currency' => Currency::PYG,
            'created_by' => $user->id,
        ], $attributes));

        OrderItem::factory()->create([
            'order_id' => $order->id,
            'quantity' => '1.0000',
            'unit_price' => $subtotal,
            'added_by' => $user->id,
        ]);

        return $order->fresh('items.modifiers');
    }
}
