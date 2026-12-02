<?php

namespace Tests\Feature;

use App\Enums\PrinterDriver;
use App\Enums\PrinterKind;
use App\Enums\PrintJobStatus;
use App\Enums\PrintStatus;
use App\Models\DiningTable;
use App\Models\KitchenStation;
use App\Models\Order;
use App\Models\Printer;
use App\Models\PrintJob;
use App\Models\Product;
use App\Models\User;
use App\Services\KitchenService;
use App\Services\PosOrderService;
use App\Services\PrintService;
use App\Services\TableSessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class KitchenAutoPrintTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{order: Order, user: User} */
    private function pendingOrder(): array
    {
        $user = User::factory()->waiter()->create();
        $this->actingAs($user);
        $station = KitchenStation::factory()->create(['code' => 'COC']);
        $session = $this->app->make(TableSessionService::class)
            ->open(DiningTable::factory()->create(), 2, $user);
        $order = $session->orders()->first();
        $product = Product::factory()->create(['name' => 'Bibimbap', 'menu_code' => '20', 'kitchen_station_id' => $station->id]);
        $this->app->make(PosOrderService::class)->addItem($order, $product, '1', [], null, $user);

        return compact('order', 'user');
    }

    private function bridgePrinter(): Printer
    {
        return Printer::query()->create([
            'name' => 'Cocina',
            'kind' => PrinterKind::Kitchen,
            'driver' => PrinterDriver::Bridge,
            'bridge_url' => 'http://bridge.test/print',
            'bridge_token' => 'secret',
            'paper_size' => '80',
            'copies' => 1,
            'is_active' => true,
        ]);
    }

    public function test_sending_to_kitchen_prints_automatically_and_marks_ticket_printed(): void
    {
        Http::fake(['bridge.test/*' => Http::response(['ok' => true])]);
        $this->bridgePrinter();
        ['order' => $order, 'user' => $user] = $this->pendingOrder();

        $this->app->make(KitchenService::class)->send($order, $user);

        Http::assertSentCount(1);
        $ticket = $order->kitchenTickets()->firstOrFail();
        $this->assertSame(PrintStatus::Printed, $ticket->print_status);
        $this->assertSame(PrintJobStatus::Printed, PrintJob::query()->firstOrFail()->status);
    }

    public function test_printer_failure_keeps_ticket_visible_in_kitchen_and_retry_updates_it(): void
    {
        Http::fake(['bridge.test/*' => Http::sequence()->pushStatus(500)->push(['ok' => true])]);
        $this->bridgePrinter();
        ['order' => $order, 'user' => $user] = $this->pendingOrder();

        $this->app->make(KitchenService::class)->send($order, $user);

        $ticket = $order->kitchenTickets()->firstOrFail();
        $this->assertSame(PrintStatus::Failed, $ticket->print_status);

        $this->actingAs(User::factory()->kitchen()->create())
            ->get(route('kitchen.board'))
            ->assertOk()
            ->assertSee($ticket->code);

        $this->app->make(PrintService::class)->retry(PrintJob::query()->firstOrFail());

        $this->assertSame(PrintStatus::Printed, $ticket->fresh()->print_status);
    }

    public function test_reprint_goes_to_the_printer_marked_as_copy(): void
    {
        Http::fake(['bridge.test/*' => Http::response(['ok' => true])]);
        $this->bridgePrinter();
        ['order' => $order, 'user' => $user] = $this->pendingOrder();
        $this->app->make(KitchenService::class)->send($order, $user);
        $ticket = $order->kitchenTickets()->firstOrFail();

        $this->app->make(KitchenService::class)->reprint($ticket, $user);

        Http::assertSentCount(2);
        $this->assertSame(1, $ticket->fresh()->reprint_count);
        $this->assertSame(2, PrintJob::query()->count());
        $this->assertTrue((bool) PrintJob::query()->latest('id')->first()->payload['copy']);
    }

    public function test_without_a_direct_printer_the_ticket_stays_pending_for_browser_printing(): void
    {
        ['order' => $order, 'user' => $user] = $this->pendingOrder();

        $this->app->make(KitchenService::class)->send($order, $user);

        $this->assertSame(PrintStatus::Pending, $order->kitchenTickets()->firstOrFail()->print_status);
    }
}
