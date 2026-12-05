<?php

namespace Tests\Feature;

use App\Enums\ChargeType;
use App\Enums\Currency;
use App\Enums\OrderItemStatus;
use App\Enums\OrderStatus;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\TableSession;
use App\Models\User;
use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ConsumptionsReportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $waiter;

    private string $date = '2026-01-15';

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->waiter = User::factory()->waiter()->create(['name' => 'Mozo Ana']);
        $this->actingAs($this->admin);
    }

    public function test_consumptions_are_listed_one_row_per_order_with_client_number_per_table(): void
    {
        [$first, $second] = $this->fixtures();

        $data = app(ReportService::class)->consumptions(Carbon::parse($this->date));

        $this->assertSame(3, $data['consumptions_count']);
        $this->assertSame('4.0000', $data['items_count']);

        $this->assertSame($first->id, $data['consumptions'][0]['order']->id);
        $this->assertSame(1, $data['consumptions'][0]['client_number']);
        $this->assertSame('Mesa 1 · Cliente 1', $data['consumptions'][0]['label']);
        $this->assertSame('Mozo Ana', $data['consumptions'][0]['waiter']);

        $this->assertSame($second->id, $data['consumptions'][1]['order']->id);
        $this->assertSame(2, $data['consumptions'][1]['client_number']);
        $this->assertSame('Mesa 1 · Cliente 2', $data['consumptions'][1]['label']);

        $this->assertSame('Mesa 2', $data['consumptions'][2]['table']);
        $this->assertSame(1, $data['consumptions'][2]['client_number']);
    }

    public function test_consumptions_totals_are_separated_by_order_currency(): void
    {
        $this->fixtures();

        $data = app(ReportService::class)->consumptions(Carbon::parse($this->date));

        $this->assertCount(2, $data['totals']);
        $this->assertSame(Currency::PYG, $data['totals'][0]['currency']);
        $this->assertSame('100000.0000', $data['totals'][0]['total']);
        $this->assertSame(Currency::USD, $data['totals'][1]['currency']);
        $this->assertSame('5.0000', $data['totals'][1]['total']);
    }

    public function test_page_shows_each_consumption_separately_and_opens_details(): void
    {
        [$first, $second, $usdOrder] = $this->fixtures();

        $this->get(route('reports.consumptions', ['date' => $this->date]))
            ->assertOk()
            ->assertSee('Mesa 1 · Cliente 1')
            ->assertSee('Mesa 1 · Cliente 2')
            ->assertSee('Mesa 2 · Cliente 1')
            ->assertSee('Bibimbap')
            ->assertSee('Gs. 100.000')
            ->assertSee('$ 5,00');

        Livewire::test('reports.consumptions')
            ->set('date', $this->date)
            ->call('openDetail', $second->id)
            ->assertSee(__('reports.consumptions.detail_title'))
            ->assertSee('Mesa 1 · Cliente 2')
            ->assertSee('Mozo Ana')
            ->assertSee('Bibimbap')
            ->assertSee('Pagado')
            ->assertSee('$ 5,00');

        Livewire::test('reports.consumptions')
            ->set('date', $this->date)
            ->call('openDetail', $usdOrder->id)
            ->assertSee('$ 5,00');
    }

    public function test_detail_shows_service_charge_discount_and_partial_balance(): void
    {
        $table = DiningTable::factory()->create(['name' => 'Mesa 9']);

        $session = TableSession::factory()->create([
            'dining_table_id' => $table->id,
            'guest_count' => 4,
            'opened_by' => $this->waiter->id,
            'opened_at' => Carbon::parse($this->date.' 20:00:00'),
        ]);

        $order = Order::factory()->create([
            'table_session_id' => $session->id,
            'created_by' => $this->waiter->id,
            'currency' => Currency::PYG,
            'service_charge_type' => ChargeType::Fixed,
            'service_charge_value' => '10000.0000',
            'service_charge_label' => 'Servicio de mesa',
            'discount_type' => ChargeType::Fixed,
            'discount_value' => '5000.0000',
            'discount_reason' => 'Cortesía',
            'created_at' => Carbon::parse($this->date.' 20:00:00'),
        ]);

        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_name' => 'Parrillada',
            'quantity' => '1.0000',
            'unit_price' => '100000.0000',
            'currency' => Currency::PYG,
            'status' => OrderItemStatus::Served,
            'added_by' => $this->waiter->id,
            'added_at' => Carbon::parse($this->date.' 20:00:00'),
        ]);

        Payment::factory()->create([
            'order_id' => $order->id,
            'amount' => '50000.0000',
            'amount_base' => '50000.0000',
            'created_by' => $this->admin->id,
            'confirmed_at' => Carbon::parse($this->date.' 20:30:00'),
        ]);

        Livewire::test('reports.consumptions')
            ->set('date', $this->date)
            ->call('openDetail', $order->id)
            ->assertSee('Mesa 9 · Cliente 1')
            ->assertSee('Servicio de mesa')
            ->assertSee('Cortesía')
            ->assertSee('Gs. 105.000')
            ->assertSee('Gs. 55.000')
            ->assertSee(__('reports.consumptions.payment_states.partial'));
    }

    public function test_cancelled_and_previous_day_orders_are_excluded(): void
    {
        [$first] = $this->fixtures();

        $session = TableSession::factory()->create([
            'dining_table_id' => $first->session->dining_table_id,
            'opened_by' => $this->waiter->id,
            'opened_at' => Carbon::parse($this->date.' 16:00:00'),
        ]);

        $cancelled = Order::factory()->create([
            'table_session_id' => $session->id,
            'created_by' => $this->waiter->id,
            'status' => OrderStatus::Cancelled,
            'created_at' => Carbon::parse($this->date.' 16:00:00'),
        ]);

        OrderItem::factory()->create([
            'order_id' => $cancelled->id,
            'product_name' => 'Producto cancelado',
            'status' => OrderItemStatus::Served,
            'added_by' => $this->waiter->id,
        ]);

        $previous = Order::factory()->create([
            'created_by' => $this->waiter->id,
            'created_at' => Carbon::parse($this->date)->subDay(),
        ]);

        OrderItem::factory()->create([
            'order_id' => $previous->id,
            'product_name' => 'Producto de ayer',
            'status' => OrderItemStatus::Served,
            'added_by' => $this->waiter->id,
        ]);

        $data = app(ReportService::class)->consumptions(Carbon::parse($this->date));

        $this->assertSame(3, $data['consumptions_count']);
        $this->assertSame('Mesa 1 · Cliente 1', $data['consumptions'][0]['label']);
        $this->assertSame('Mesa 1 · Cliente 2', $data['consumptions'][1]['label']);
        $this->assertStringNotContainsString('Producto cancelado', implode(' ', array_map(
            fn (array $row): string => $row['items']->pluck('product_name')->implode(' '),
            $data['consumptions'],
        )));
    }

    public function test_a4_and_thermal_prints_are_available(): void
    {
        $this->fixtures();

        $this->get(route('reports.consumptions.print.a4', ['date' => $this->date]))
            ->assertOk()
            ->assertSee('Mesa / Cliente')
            ->assertSee('Mesa 1')
            ->assertSee('Cliente 1')
            ->assertSee('Bibimbap')
            ->assertSee('Cliente 2');

        $this->get(route('reports.consumptions.print.thermal', ['date' => $this->date]))
            ->assertOk()
            ->assertSee('size: 80mm auto', false)
            ->assertSee('Mesa 1 · Cliente 1')
            ->assertSee('Bibimbap');
    }

    public function test_consumptions_can_be_exported_as_xlsx(): void
    {
        $this->fixtures();

        $response = $this->get(route('reports.consumptions.export.xlsx', ['date' => $this->date]));

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->assertStringContainsString('consumos-'.$this->date.'.xlsx', $response->headers->get('Content-Disposition'));

        $path = tempnam(sys_get_temp_dir(), 'test-consumos-').'.xlsx';
        file_put_contents($path, $response->getContent());

        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($path) === true);

        foreach ([1, 2, 3] as $sheet) {
            $this->assertNotFalse($zip->locateName('xl/worksheets/sheet'.$sheet.'.xml'));
        }

        $summary = $zip->getFromName('xl/worksheets/sheet1.xml');
        $details = $zip->getFromName('xl/worksheets/sheet2.xml');
        $zip->close();
        @unlink($path);

        $this->assertStringContainsString('Mesa 1', $summary);
        $this->assertStringContainsString('Bibimbap', $details);
    }

    public function test_consumptions_can_be_exported_as_pdf(): void
    {
        $this->fixtures();

        $response = $this->get(route('reports.consumptions.export.pdf', ['date' => $this->date]));

        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');

        $body = $response->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $body);
        $this->assertStringContainsString('%%EOF', $body);
        $this->assertStringContainsString('/Type /Catalog', $body);
        $this->assertStringContainsString('Mesa 1', $body);
        $this->assertStringContainsString('consumos-'.$this->date.'.pdf', $response->headers->get('Content-Disposition'));
    }

    public function test_pdf_export_paginates_long_days(): void
    {
        $table = DiningTable::factory()->create(['name' => 'Mesa 20']);

        for ($i = 0; $i < 20; $i++) {
            $this->orderFor(
                $table,
                Carbon::parse($this->date.' 10:00:00')->addMinutes($i)->toDateTimeString(),
                'Plato '.$i,
                '1.0000',
                '10000.0000',
            );
        }

        $response = $this->get(route('reports.consumptions.export.pdf', ['date' => $this->date]));

        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');

        $body = $response->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $body);
        $this->assertStringContainsString('%%EOF', $body);
        $this->assertMatchesRegularExpression('/\/Type \/Pages \/Kids \[[^\]]+\] \/Count (\d+) >>/', $body);
        preg_match('/\/Type \/Pages \/Kids \[[^\]]+\] \/Count (\d+) >>/', $body, $matches);
        $this->assertGreaterThan(1, (int) $matches[1]);
    }

    public function test_cashier_and_waiter_cannot_open_consumptions_report(): void
    {
        foreach ([User::factory()->cashier()->create(), User::factory()->waiter()->create()] as $user) {
            $this->actingAs($user);

            $this->get(route('reports.consumptions'))->assertForbidden();
            $this->get(route('reports.consumptions.export.xlsx'))->assertForbidden();
            $this->get(route('reports.consumptions.print.a4'))->assertForbidden();
        }
    }

    /**
     * @return array{0: Order, 1: Order, 2: Order}
     */
    private function fixtures(): array
    {
        $tableOne = DiningTable::factory()->create(['name' => 'Mesa 1']);
        $tableTwo = DiningTable::factory()->create(['name' => 'Mesa 2']);

        $first = $this->orderFor($tableOne, '2026-01-15 12:00:00', 'Bibimbap', '2.0000', '45000.0000');
        $second = $this->orderFor($tableOne, '2026-01-15 13:30:00', 'Kimchi', '1.0000', '10000.0000');
        $usd = $this->orderFor($tableTwo, '2026-01-15 14:00:00', 'Ramen', '1.0000', '5.0000', Currency::USD);

        Payment::factory()->create([
            'order_id' => $first->id,
            'amount' => '90000.0000',
            'amount_base' => '90000.0000',
            'created_by' => $this->admin->id,
            'confirmed_at' => Carbon::parse($this->date.' 12:30:00'),
        ]);

        Payment::factory()->create([
            'order_id' => $second->id,
            'amount' => '10000.0000',
            'amount_base' => '10000.0000',
            'created_by' => $this->admin->id,
            'confirmed_at' => Carbon::parse($this->date.' 13:40:00'),
        ]);

        return [$first, $second, $usd];
    }

    private function orderFor(
        DiningTable $table,
        string $createdAt,
        string $product,
        string $quantity,
        string $price,
        Currency $currency = Currency::PYG,
    ): Order {
        $session = TableSession::factory()->create([
            'dining_table_id' => $table->id,
            'guest_count' => 2,
            'opened_by' => $this->waiter->id,
            'opened_at' => Carbon::parse($createdAt),
        ]);

        $order = Order::factory()->create([
            'table_session_id' => $session->id,
            'created_by' => $this->waiter->id,
            'currency' => $currency,
            'created_at' => Carbon::parse($createdAt),
        ]);

        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_name' => $product,
            'quantity' => $quantity,
            'unit_price' => $price,
            'currency' => $currency,
            'status' => OrderItemStatus::Served,
            'added_by' => $this->waiter->id,
            'added_at' => Carbon::parse($createdAt),
        ]);

        return $order;
    }
}
