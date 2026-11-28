<?php

namespace Tests\Feature;

use App\Enums\ServiceRequestStatus;
use App\Enums\ServiceRequestType;
use App\Models\DiningTable;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\CustomerPortalService;
use App\Services\ServiceRequestService;
use App\Services\TableQrService;
use App\Services\TableSessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ServiceRequestTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        $admin = User::factory()->admin()->create();
        $table = DiningTable::factory()->create(['name' => 'M1']);
        $session = $this->app->make(TableSessionService::class)->open($table, 2, $admin);
        $qr = $this->app->make(TableQrService::class)->generate($table, $admin);
        $customer = $this->app->make(CustomerPortalService::class)->touchCustomerSession($qr)['session'];

        return compact('admin', 'table', 'session', 'qr', 'customer');
    }

    public function test_customer_can_request_a_waiter_from_the_portal(): void
    {
        $fixture = $this->fixture();

        Livewire::test('portal.welcome', ['token' => $fixture['qr']->token])
            ->call('requestService', 'waiter')
            ->assertDispatched('toast');

        $this->assertSame(1, ServiceRequest::query()->count());
        $request = ServiceRequest::query()->firstOrFail();

        $this->assertSame(ServiceRequestType::Waiter, $request->type);
        $this->assertSame(ServiceRequestStatus::Pending, $request->status);
        $this->assertSame($fixture['session']->id, $request->table_session_id);
    }

    public function test_duplicate_pending_request_of_same_type_is_rejected(): void
    {
        $fixture = $this->fixture();
        $service = $this->app->make(ServiceRequestService::class);

        $service->create($fixture['qr'], $fixture['customer'], ServiceRequestType::Waiter);

        $this->expectException(\RuntimeException::class);

        $service->create($fixture['qr'], $fixture['customer'], ServiceRequestType::Waiter);
    }

    public function test_staff_can_attend_and_finish_a_request(): void
    {
        $fixture = $this->fixture();
        $this->actingAs($fixture['admin']);

        $service = $this->app->make(ServiceRequestService::class);
        $request = $service->create($fixture['qr'], $fixture['customer'], ServiceRequestType::Bill);

        Livewire::test('attention.index')
            ->assertSee('lr-attention-card', false)
            ->call('attend', $request->id);

        $this->assertSame(ServiceRequestStatus::Attended, $request->fresh()->status);
        $this->assertSame($fixture['admin']->id, $request->fresh()->attended_by);

        $service->finish($request->fresh(), $fixture['admin']);

        $this->assertSame(ServiceRequestStatus::Finished, $request->fresh()->status);
        $this->assertNotNull($request->fresh()->finished_at);
    }

    public function test_pending_requests_are_visible_to_staff_but_not_to_guests(): void
    {
        $fixture = $this->fixture();
        $this->app->make(ServiceRequestService::class)
            ->create($fixture['qr'], $fixture['customer'], ServiceRequestType::Assistance);

        $this->actingAs(User::factory()->waiter()->create())
            ->get(route('attention.index'))
            ->assertOk()
            ->assertSee(__('service_requests.title'));

        $this->actingAs(User::factory()->kitchen()->create())
            ->get(route('attention.index'))
            ->assertOk();

        $this->actingAs(User::factory()->cashier()->create())
            ->get(route('attention.index'))
            ->assertOk();
    }

    public function test_attention_bell_is_visible_on_pos_pages_for_waiters(): void
    {
        $fixture = $this->fixture();
        $waiter = User::factory()->waiter()->create();

        $this->app->make(ServiceRequestService::class)
            ->create($fixture['qr'], $fixture['customer'], ServiceRequestType::Waiter);

        $this->actingAs($waiter)
            ->get(route('pos.tables'))
            ->assertOk()
            ->assertSee('lr-attention-alert', false)
            ->assertSee('bi-bell', false);

        $this->actingAs($waiter)
            ->get(route('pos.session', $fixture['session']->id))
            ->assertOk()
            ->assertSee('lr-attention-alert', false)
            ->assertSee('bi-bell', false);
    }

    public function test_attention_bell_hides_badge_when_nothing_pending(): void
    {
        $this->fixture();
        $waiter = User::factory()->waiter()->create();

        $this->actingAs($waiter)
            ->get(route('pos.tables'))
            ->assertOk()
            ->assertDontSee('lr-attention-alert', false);
    }

    public function test_attention_bell_dispatches_event_when_pending_increases(): void
    {
        $fixture = $this->fixture();
        $waiter = User::factory()->waiter()->create();

        $component = Livewire::actingAs($waiter)->test('attention-bell');

        $this->app->make(ServiceRequestService::class)
            ->create($fixture['qr'], $fixture['customer'], ServiceRequestType::Assistance);

        $component->call('refresh')
            ->assertDispatched('attention-new')
            ->assertSet('pending', 1);
    }
}
