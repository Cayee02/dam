<?php

namespace Tests\Feature;

use App\Enums\DigitalEventType;
use App\Enums\ServiceRequestType;
use App\Models\Category;
use App\Models\CustomerSession;
use App\Models\DigitalEvent;
use App\Models\DiningTable;
use App\Models\KitchenStation;
use App\Models\Product;
use App\Models\User;
use App\Services\CustomerPortalService;
use App\Services\DigitalAnalyticsService;
use App\Services\DigitalCartService;
use App\Services\DigitalEventService;
use App\Services\DigitalOrderService;
use App\Services\ServiceRequestService;
use App\Services\TableQrService;
use App\Services\TableSessionService;
use Database\Seeders\KitchenStationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DigitalAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, mixed> */
    private function fixture(): array
    {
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

        $portal = $this->app->make(CustomerPortalService::class);
        $portal->resolve($qr->token);
        $customer = $portal->touchCustomerSession($qr)['session'];

        return compact('admin', 'table', 'session', 'qr', 'product', 'customer');
    }

    public function test_opening_the_portal_records_one_scan_event_per_visitor(): void
    {
        ['qr' => $qr] = $this->fixture();
        $portal = $this->app->make(CustomerPortalService::class);

        $portal->resolve($qr->token);
        $portal->resolve($qr->token);

        $this->assertSame(1, DigitalEvent::query()->where('type', DigitalEventType::QrScan)->count());
        $this->assertSame(1, DigitalEvent::query()->count());
    }

    public function test_order_submission_and_confirmation_are_recorded(): void
    {
        $fixture = $this->fixture();
        $this->actingAs($fixture['admin']);

        $this->app->make(DigitalCartService::class)->add($fixture['customer'], $fixture['product']->id, 1);
        $order = $this->app->make(DigitalOrderService::class)->submit($fixture['customer']);

        $this->assertSame(1, DigitalEvent::query()->where('type', DigitalEventType::DigitalOrder)->count());
        $this->assertSame(0, DigitalEvent::query()->where('type', DigitalEventType::DigitalOrderConfirmed)->count());

        $this->app->make(DigitalOrderService::class)->confirm($order);

        $this->assertSame(1, DigitalEvent::query()->where('type', DigitalEventType::DigitalOrderConfirmed)->count());
    }

    public function test_duplicate_order_submission_does_not_record_another_event(): void
    {
        $fixture = $this->fixture();
        $cart = $this->app->make(DigitalCartService::class);
        $orders = $this->app->make(DigitalOrderService::class);

        $cart->add($fixture['customer'], $fixture['product']->id, 1);
        $orders->submit($fixture['customer']);

        $cart->add($fixture['customer'], $fixture['product']->id, 1);
        $orders->submit($fixture['customer']);

        $this->assertSame(1, DigitalEvent::query()->where('type', DigitalEventType::DigitalOrder)->count());
    }

    public function test_service_request_is_recorded_once(): void
    {
        $fixture = $this->fixture();
        $service = $this->app->make(ServiceRequestService::class);

        $service->create($fixture['qr'], $fixture['customer'], ServiceRequestType::Waiter);

        $this->assertSame(1, DigitalEvent::query()->where('type', DigitalEventType::ServiceRequest)->count());
    }

    public function test_summary_uses_only_recorded_events(): void
    {
        $fixture = $this->fixture();
        $events = $this->app->make(DigitalEventService::class);

        $other = CustomerSession::query()->create([
            'table_qr_code_id' => $fixture['qr']->id,
            'visitor_token' => 'otro-visitante',
            'locale' => 'es',
            'started_at' => now(),
            'last_seen_at' => now(),
        ]);
        $events->recordScan($fixture['qr'], $other);

        $cart = $this->app->make(DigitalCartService::class);
        $cart->add($fixture['customer'], $fixture['product']->id, 1);
        $this->app->make(DigitalOrderService::class)->submit($fixture['customer']);

        $this->app->make(ServiceRequestService::class)->create(
            $fixture['qr'],
            $fixture['customer'],
            ServiceRequestType::Bill,
        );

        $summary = $this->app->make(DigitalAnalyticsService::class)
            ->summary(now()->startOfMonth(), now());

        $this->assertSame(2, $summary['scans']);
        $this->assertSame(1, $summary['orders']);
        $this->assertSame(1, $summary['requests']);
        $this->assertSame(0, $summary['confirmations']);
        $this->assertSame('50.0', $summary['conversion']);
        $this->assertCount(1, $summary['by_day']);
        $this->assertCount(1, $summary['by_table']);
        $this->assertSame('M1', $summary['by_table'][0]['table']);
        $this->assertSame(__('service_requests.type.bill'), $summary['by_request_type'][0]['label']);
        $this->assertSame(__('smart_dining.digital_status.pending_confirmation'), $summary['by_order_status'][0]['label']);
    }

    public function test_report_is_available_only_to_users_with_view_reports(): void
    {
        $fixture = $this->fixture();

        $this->actingAs($fixture['admin'])
            ->get(route('reports.digital'))
            ->assertOk()
            ->assertSee(__('digital_analytics.title'));

        $this->actingAs(User::factory()->waiter()->create())
            ->get(route('reports.digital'))
            ->assertForbidden();
    }
}
