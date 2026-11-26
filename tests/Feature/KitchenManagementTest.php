<?php

namespace Tests\Feature;

use App\Enums\KitchenTicketStatus;
use App\Enums\PrintStatus;
use App\Models\KitchenStation;
use App\Models\KitchenTicket;
use App\Models\OrderItem;
use App\Models\User;
use Database\Seeders\KitchenStationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class KitchenManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_stations_are_seeded(): void
    {
        $this->seed(KitchenStationSeeder::class);

        $this->assertSame(3, KitchenStation::query()->count());
        $cocina = KitchenStation::query()->where('code', 'COC')->firstOrFail();

        $this->assertSame('Kitchen', $cocina->translate('name', 'en'));
        $this->assertSame('주방', $cocina->translate('name', 'ko'));
    }

    public function test_admin_can_create_station_with_translations(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test('kitchen.stations')
            ->call('create')
            ->set('name.es', 'Parrilla')
            ->set('name.ko', '구이')
            ->set('code', 'PAR')
            ->set('paper_size', '58')
            ->call('save')
            ->assertSet('status', __('kitchen.stations.created'));

        $station = KitchenStation::query()->where('code', 'PAR')->firstOrFail();

        $this->assertSame('Parrilla', $station->translate('name'));
        $this->assertSame('구이', $station->translate('name', 'ko'));
        $this->assertSame('58', $station->paper_size);
    }

    public function test_kds_board_renders_and_waiter_can_view_it(): void
    {
        $station = KitchenStation::factory()->create();
        $ticket = KitchenTicket::factory()->create([
            'kitchen_station_id' => $station->id,
            'code' => 'COC-007',
        ]);
        $ticket->items()->create([
            'order_item_id' => OrderItem::factory()->create(['order_id' => $ticket->order_id])->id,
            'quantity' => '1.0000',
            'product_name' => 'Bibimbap',
        ]);

        $this->actingAs(User::factory()->waiter()->create())
            ->get(route('kitchen.board'))
            ->assertOk()
            ->assertSee('COC-007')
            ->assertSee('Bibimbap');
    }

    public function test_reprint_redirects_to_print_view_marked_as_copy(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $ticket = KitchenTicket::factory()->create(['code' => 'COC-010']);
        $this->assertNotNull($ticket->fresh()->station);

        Livewire::test('kitchen.board')
            ->call('reprint', $ticket->id)
            ->assertRedirect(route('kitchen.ticket.print', ['kitchenTicket' => $ticket->id, 'copy' => 1]));

        $this->get(route('kitchen.ticket.print', ['kitchenTicket' => $ticket->id, 'copy' => 1]))
            ->assertOk()
            ->assertSee(__('kitchen.labels.copy'));
    }

    public function test_print_confirmation_updates_print_status(): void
    {
        $this->actingAs(User::factory()->kitchen()->create());
        $ticket = KitchenTicket::factory()->create(['print_status' => PrintStatus::Pending]);

        Livewire::test('kitchen.board')->call('confirmPrint', $ticket->id);

        $this->assertSame(PrintStatus::Printed, $ticket->fresh()->print_status);
        $this->assertNotNull($ticket->fresh()->printed_at);
        $this->assertSame(KitchenTicketStatus::Pending, $ticket->fresh()->status);
    }

    public function test_waiter_cannot_configure_stations(): void
    {
        $this->actingAs(User::factory()->waiter()->create());

        $this->get(route('kitchen.stations.index'))->assertForbidden();
    }
}
