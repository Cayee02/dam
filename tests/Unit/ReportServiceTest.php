<?php

namespace Tests\Unit;

use App\Enums\PaymentStatus;
use App\Enums\RefundStatus;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_daily_report_reconciles_payments_and_refunds(): void
    {
        $user = User::factory()->cashier()->create();
        $item = OrderItem::factory()->create(['added_by' => $user->id, 'unit_price' => '100.0000']);
        $payment = Payment::factory()->create([
            'order_id' => $item->order_id,
            'amount_base' => '100.0000',
            'status' => PaymentStatus::Confirmed,
            'created_by' => $user->id,
            'confirmed_at' => now(),
        ]);
        Refund::factory()->create([
            'payment_id' => $payment->id,
            'order_id' => $item->order_id,
            'amount' => '25.0000',
            'status' => RefundStatus::Completed,
            'created_by' => $user->id,
        ]);

        $report = $this->app->make(ReportService::class)->daily(now());

        $this->assertSame('100.0000', $report['gross']);
        $this->assertSame('25.0000', $report['refunded']);
        $this->assertSame('75.0000', $report['net']);
        $this->assertSame(1, $report['payments_count']);
    }

    public function test_sales_report_groups_products_methods_and_users(): void
    {
        $user = User::factory()->cashier()->create();
        $item = OrderItem::factory()->create([
            'product_name' => 'Bibimbap',
            'quantity' => '2.0000',
            'unit_price' => '30.0000',
            'added_by' => $user->id,
        ]);
        Payment::factory()->create([
            'order_id' => $item->order_id,
            'amount_base' => '60.0000',
            'created_by' => $user->id,
            'confirmed_at' => now(),
        ]);

        $report = $this->app->make(ReportService::class)->sales([
            'from' => now()->subDay()->toDateString(),
            'to' => now()->toDateString(),
        ]);

        $this->assertSame('60.0000', $report['products'][0]['total']);
        $this->assertSame('2.0000', $report['products'][0]['quantity']);
        $this->assertSame('60.0000', $report['methods'][0]['total']);
        $this->assertSame($user->name, $report['users'][0]['name']);
    }
}
