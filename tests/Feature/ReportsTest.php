<?php

namespace Tests\Feature;

use App\Contracts\Fiscal\FiscalAdapter;
use App\Enums\OrderItemStatus;
use App\Models\CashSession;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\User;
use App\Services\Fiscal\DisabledFiscalAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_all_report_pages(): void
    {
        $user = User::factory()->admin()->create();
        $this->actingAs($user);

        // Dos pagos de hoy para ejercer el reporte diario con una
        // colección de más de una fila (ver nota en los otros tests de
        // este archivo sobre por qué 1 sola fila no alcanza para detectar
        // un N+1 real).
        Payment::factory()->create(['created_by' => $user->id, 'confirmed_at' => now()]);
        Payment::factory()->create(['created_by' => $user->id, 'confirmed_at' => now()]);

        $this->get(route('reports.index'))->assertOk()->assertSee(__('reports.daily.title'));
        $this->get(route('reports.sales'))->assertOk()->assertSee(__('reports.sales.title'));
        $this->get(route('reports.cash'))->assertOk()->assertSee(__('reports.cash.title'));
    }

    public function test_cash_report_shows_audit_and_payment_breakdown(): void
    {
        $user = User::factory()->admin()->create();
        $this->actingAs($user);

        Livewire::test('cash.index')
            ->set('opening.PYG', '100000')
            ->call('openSession');

        $session = CashSession::query()->firstOrFail();
        // Dos pagos (con métodos distintos) para que las colecciones del
        // reporte tengan más de una fila: Eloquent sólo activa la
        // detección de N+1 en colecciones de 2 o más modelos.
        Payment::factory()->create([
            'cash_session_id' => $session->id,
            'amount_base' => '45000.0000',
            'created_by' => $user->id,
            'confirmed_at' => now(),
        ]);
        Payment::factory()->create([
            'cash_session_id' => $session->id,
            'amount_base' => '12000.0000',
            'created_by' => $user->id,
            'confirmed_at' => now(),
        ]);

        $this->get(route('reports.cash'))
            ->assertOk()
            ->assertSee('lr-cash-report-hero', false)
            ->assertSee('lr-cash-audit', false)
            ->assertSee('lr-cash-recent', false)
            ->assertSee('lr-shift-report-table', false)
            ->assertSee(__('reports.cash.shifts'))
            ->assertSee(__('reports.cash.payments_count'));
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

    public function test_sales_report_shows_kpis_and_product_bars(): void
    {
        $user = User::factory()->admin()->create();
        $this->actingAs($user);

        $item = OrderItem::factory()->create([
            'product_name' => 'Bibimbap',
            'quantity' => '2.0000',
            'unit_price' => '45000.0000',
            'status' => OrderItemStatus::Served,
            'added_by' => $user->id,
        ]);
        // Dos pagos para forzar una colección con más de una fila (ver
        // comentario equivalente en el reporte de caja más arriba).
        Payment::factory()->create([
            'order_id' => $item->order_id,
            'amount_base' => '45000.0000',
            'created_by' => $user->id,
            'confirmed_at' => now(),
        ]);
        Payment::factory()->create([
            'order_id' => $item->order_id,
            'amount_base' => '45000.0000',
            'created_by' => $user->id,
            'confirmed_at' => now(),
        ]);

        $this->get(route('reports.sales', [
            'from' => now()->subDay()->toDateString(),
            'to' => now()->toDateString(),
        ]))
            ->assertOk()
            ->assertSee('lr-report-kpis', false)
            ->assertSee('lr-report-bar', false)
            ->assertSee('lr-report-equivalents', false)
            ->assertSee(__('reports.sales.items_sold'));
    }

    private function salesExportData(User $user): array
    {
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

        return [
            'from' => now()->subDay()->toDateString(),
            'to' => now()->toDateString(),
        ];
    }

    public function test_sales_can_be_exported_as_xlsx(): void
    {
        $user = User::factory()->admin()->create();
        $this->actingAs($user);
        $filters = $this->salesExportData($user);

        $response = $this->get(route('reports.sales.export.xlsx', $filters));

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->assertStringContainsString('ventas-', $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('.xlsx', $response->headers->get('Content-Disposition'));

        $path = tempnam(sys_get_temp_dir(), 'test-').'.xlsx';
        file_put_contents($path, $response->getContent());

        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($path) === true);
        $this->assertNotFalse($zip->locateName('xl/worksheets/sheet1.xml'));
        $this->assertNotFalse($zip->locateName('xl/worksheets/sheet2.xml'));
        $zip->close();
        @unlink($path);
    }

    public function test_sales_can_be_exported_as_pdf(): void
    {
        $user = User::factory()->admin()->create();
        $this->actingAs($user);
        $filters = $this->salesExportData($user);

        $response = $this->get(route('reports.sales.export.pdf', $filters));

        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');

        $body = $response->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $body);
        $this->assertStringContainsString('%%EOF', $body);
        $this->assertStringContainsString('/Type /Catalog', $body);
        $this->assertStringContainsString('.pdf', $response->headers->get('Content-Disposition'));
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
