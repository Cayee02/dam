<?php

namespace Tests\Feature;

use App\Enums\OrderItemStatus;
use App\Enums\PrinterDriver;
use App\Enums\PrinterKind;
use App\Enums\PrintJobStatus;
use App\Models\KitchenStation;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Printer;
use App\Models\PrintJob;
use App\Models\Product;
use App\Models\User;
use App\Services\KitchenService;
use App\Services\PrintService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PrinterQueueTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_configure_a_network_printer(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test('settings.printers')
            ->assertSee(__('printers.title'))
            ->set('name', 'Caja principal')
            ->set('kind', 'cash')
            ->set('driver', 'network')
            ->set('host', '192.168.1.50')
            ->set('port', 9100)
            ->call('save')
            ->assertDispatched('toast')
            ->assertSee('192.168.1.50', false);

        $this->assertSame(1, Printer::query()->count());
        $this->assertSame(9100, (int) Printer::query()->first()->port);
    }

    public function test_waiter_cannot_configure_printers(): void
    {
        $this->actingAs(User::factory()->waiter()->create());

        $this->get(route('settings.printers'))->assertForbidden();
    }

    public function test_sending_to_kitchen_enqueues_a_print_job(): void
    {
        $user = User::factory()->waiter()->create();
        $this->actingAs($user);

        $station = KitchenStation::factory()->create(['code' => 'COC']);
        Printer::query()->create([
            'name' => 'Cocina',
            'kind' => PrinterKind::Kitchen,
            'driver' => PrinterDriver::Browser,
            'kitchen_station_id' => $station->id,
            'is_active' => true,
            'created_by' => $user->id,
        ]);

        $order = Order::factory()->create(['created_by' => $user->id]);
        $product = Product::factory()->create(['kitchen_station_id' => $station->id]);
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'status' => OrderItemStatus::Draft,
            'added_by' => $user->id,
        ]);

        $this->app->make(KitchenService::class)->send($order, $user);

        $this->assertSame(1, PrintJob::query()->where('type', 'kitchen')->count());
        $this->assertSame(PrintJobStatus::Pending, PrintJob::query()->first()->status);
    }

    public function test_failed_network_print_does_not_break_the_job_record(): void
    {
        $user = User::factory()->admin()->create();
        $this->actingAs($user);

        $printer = Printer::query()->create([
            'name' => 'RP331A',
            'kind' => PrinterKind::Cash,
            'driver' => PrinterDriver::Network,
            'host' => '127.0.0.1',
            'port' => 1,
            'is_active' => true,
            'created_by' => $user->id,
        ]);

        $count = $this->app->make(PrintService::class)->enqueue(
            'receipt',
            99,
            ['payment_id' => 99, 'amount' => 'Gs. 1.000'],
            PrinterKind::Cash,
        );

        $job = PrintJob::query()->first();

        $this->assertSame(1, $count);
        $this->assertSame(PrintJobStatus::Failed, $job->status);
        $this->assertNotNull($job->error);
        $this->assertSame(1, $job->attempts);
        $this->assertSame($printer->id, $job->printer_id);
    }
}
