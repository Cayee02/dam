<?php

namespace Tests\Feature;

use App\Contracts\Fiscal\FiscalAdapter;
use App\Enums\OrderItemStatus;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\User;
use App\Services\Fiscal\DisabledFiscalAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_all_report_pages(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('reports.index'))->assertOk()->assertSee(__('reports.daily.title'));
        $this->get(route('reports.sales'))->assertOk()->assertSee(__('reports.sales.title'));
        $this->get(route('reports.cash'))->assertOk()->assertSee(__('reports.cash.title'));
    }

    public function test_cashier_can_only_open_cash_report(): void
    {
        $this->actingAs(User::factory()->cashier()->create());

        $this->get(route('reports.cash'))->assertOk();
        $this->get(route('reports.index'))->assertForbidden();
        $this->get(route('reports.sales'))->assertForbidden();
    }

    public function test_waiter_cannot_open_reports(): void
    {
        $this->actingAs(User::factory()->waiter()->create());

        $this->get(route('reports.index'))->assertForbidden();
        $this->get(route('reports.cash'))->assertForbidden();
    }

    public function test_sales_can_be_exported_as_csv(): void
    {
        $user = User::factory()->admin()->create();
        $this->actingAs($user);

        $item = OrderItem::factory()->create([
            'product_name' => 'Bibimbap',
            'quantity' => '1.0000',
            'unit_price' => '45000.0000',
            'status' => OrderItemStatus::Served,
            'added_by' => $user->id,
        ]);
        Payment::factory()->create([
            'order_id' => $item->order_id,
            'amount_base' => '45000.0000',
            'created_by' => $user->id,
            'confirmed_at' => now(),
        ]);

        $response = $this->get(route('reports.sales.export', [
            'from' => now()->subDay()->toDateString(),
            'to' => now()->toDateString(),
        ]));

        $response->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $this->assertStringContainsString('ventas-', $response->headers->get('Content-Disposition'));
    }

    public function test_fiscal_adapter_is_disabled_by_default(): void
    {
        $adapter = app(FiscalAdapter::class);

        $this->assertInstanceOf(DisabledFiscalAdapter::class, $adapter);
        $this->assertFalse($adapter->enabled());

        $this->expectException(RuntimeException::class);
        $adapter->issue(OrderItem::factory()->create()->order);
    }
}
