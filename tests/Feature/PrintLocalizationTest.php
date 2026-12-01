<?php

namespace Tests\Feature;

use App\Enums\Currency;
use App\Models\DiningTable;
use App\Models\ExchangeRate;
use App\Models\KitchenStation;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Precheck;
use App\Models\Product;
use App\Models\RestaurantProfile;
use App\Models\User;
use App\Services\Export\EscPos;
use App\Services\KitchenService;
use App\Services\PosOrderService;
use App\Services\PrintTextService;
use App\Services\TableSessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PrintLocalizationTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, mixed> */
    private function fixture(): array
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $station = KitchenStation::factory()->create(['code' => 'COC']);
        $session = $this->app->make(TableSessionService::class)
            ->open(DiningTable::factory()->create(['name' => 'Mesa 9']), 2, $admin);
        $order = $session->orders()->first();

        $product = Product::factory()->create([
            'name' => 'Bibimbap',
            'price' => '45000.0000',
            'kitchen_station_id' => $station->id,
        ]);
        $product->syncTranslations(['name' => ['es' => 'Bibimbap', 'ko' => '비빔밥']]);

        $this->app->make(PosOrderService::class)->addItem($order, $product, '1', [], null, $admin);

        return compact('admin', 'station', 'session', 'order', 'product');
    }

    /** @param  array<string, mixed>  $values */
    private function settings(array $values): void
    {
        $profile = RestaurantProfile::current();
        $profile->update([
            'sales_print_settings' => array_merge($profile->salesPrintSettings(), $values),
        ]);
    }

    public function test_kitchen_ticket_prints_dish_and_labels_in_both_languages(): void
    {
        $fixture = $this->fixture();
        $this->app->make(KitchenService::class)->send($fixture['order'], $fixture['admin']);
        $ticket = $fixture['order']->kitchenTickets()->firstOrFail();

        $this->get(route('kitchen.ticket.print', $ticket))
            ->assertOk()
            ->assertSee('Bibimbap / 비빔밥')
            ->assertSee('Comanda de cocina / 주방 주문서')
            ->assertSee('Mesa / 테이블')
            ->assertSee('Ocupantes / 인원');
    }

    public function test_precheck_respects_paper_font_copies_and_toggles(): void
    {
        $fixture = $this->fixture();
        $this->settings([
            'paper' => '58',
            'font_size' => 'large',
            'intensity' => 'max',
            'copies' => 2,
            'sku' => true,
            'tax_breakdown' => true,
            'daily_rates' => true,
            'currency_equivalents' => true,
            'cashier' => true,
            'seller' => true,
            'barcode' => true,
            'auto_print' => false,
        ]);
        ExchangeRate::factory()->create(['from_currency' => Currency::USD, 'to_currency' => Currency::PYG]);
        ExchangeRate::factory()->create(['from_currency' => Currency::BRL, 'to_currency' => Currency::PYG, 'rate' => '1500.00000000']);

        $precheck = Precheck::factory()->create([
            'order_id' => $fixture['order']->id,
            'created_by' => $fixture['admin']->id,
        ]);

        $html = $this->get(route('cash.precheck.print', $precheck))
            ->assertOk()
            ->assertSee('size: 58mm auto', false)
            ->assertSee('font-size: 14px', false)
            ->assertSee('font-weight: 800;', false)
            ->assertSee('Bibimbap / 비빔밥')
            ->assertSee('P-'.$fixture['product']->id)
            ->assertSee('IVA incluido 10% / 부가세 포함 10%')
            ->assertSee('Cotizaciones del día / 오늘의 환율')
            ->assertSee('Cajero / 계산원')
            ->assertSee('Vendedor / 판매원')
            ->assertSee('class="barcode"', false)
            ->getContent();

        $this->assertSame(2, substr_count($html, 'class="print-copy"'));
        $this->assertSame(1, substr_count($html, 'class="page-break"'));
    }

    public function test_receipt_includes_items_sku_tax_seller_and_bilingual_names(): void
    {
        $fixture = $this->fixture();
        $this->settings([
            'paper' => '58',
            'font_size' => 'large',
            'copies' => 2,
            'sku' => true,
            'tax_breakdown' => true,
            'daily_rates' => true,
            'seller' => true,
            'cashier' => true,
            'barcode' => false,
            'auto_print' => false,
            'footer_message' => 'Vuelva pronto',
        ]);
        ExchangeRate::factory()->create(['from_currency' => Currency::USD, 'to_currency' => Currency::PYG]);

        $payment = Payment::factory()->create([
            'order_id' => $fixture['order']->id,
            'amount' => '45000.0000',
            'amount_base' => '45000.0000',
            'created_by' => $fixture['admin']->id,
            'confirmed_at' => now(),
        ]);

        $html = $this->get(route('cash.payment.receipt', $payment))
            ->assertOk()
            ->assertSee('size: 58mm auto', false)
            ->assertSee('font-size: 14px', false)
            ->assertSee('Bibimbap / 비빔밥')
            ->assertSee('P-'.$fixture['product']->id)
            ->assertSee('IVA incluido 10% / 부가세 포함 10%')
            ->assertSee('Cajero / 계산원')
            ->assertSee('Vendedor / 판매원')
            ->assertSee('Vuelva pronto')
            ->assertDontSee('class="barcode"', false)
            ->getContent();

        $this->assertSame(2, substr_count($html, 'class="print-copy"'));
    }

    public function test_print_text_service_uses_translations_and_snapshot_fallback(): void
    {
        $fixture = $this->fixture();
        $service = $this->app->make(PrintTextService::class);

        $item = new OrderItem(['product_name' => 'Bibimbap']);
        $item->setRelation('product', $fixture['product']);

        $this->assertSame('Bibimbap / 비빔밥', $service->product($item));
        $this->assertSame('Bibimbap', $service->product(new OrderItem(['product_name' => 'Bibimbap'])));
        $this->assertSame('P-'.$fixture['product']->id, $service->productCode($fixture['product']));
        $this->assertSame('Mesa / 테이블', $service->label('kitchen.labels.table'));
    }

    public function test_thermal_printer_encoding_follows_the_utf8_setting(): void
    {
        $latin = EscPos::build([['type' => 'text', 'text' => '비빔밥']]);
        $utf8 = EscPos::build([['type' => 'text', 'text' => '비빔밥']], 48, 1, true);

        $this->assertStringNotContainsString('비빔밥', $latin);
        $this->assertStringContainsString('비빔밥', $utf8);
    }

    public function test_settings_page_exposes_language_controls_without_raw_keys(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test('settings.sales-print')
            ->assertSee(__('sales_print.bilingual'))
            ->assertSee(__('sales_print.espos_utf8'))
            ->assertSee(__('sales_print.applies_to'))
            ->assertDontSee('sales_print.tax_breakdown')
            ->assertDontSee('sales_print.currency_equivalents')
            ->set('bilingual', true)
            ->set('espos_utf8', true)
            ->call('save')
            ->assertDispatched('toast');

        $settings = RestaurantProfile::current()->salesPrintSettings();

        $this->assertTrue($settings['bilingual']);
        $this->assertTrue($settings['espos_utf8']);
    }
}
