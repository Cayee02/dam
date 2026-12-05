<?php

namespace Tests\Feature;

use App\Enums\PrinterDriver;
use App\Enums\PrinterKind;
use App\Enums\PrintJobStatus;
use App\Jobs\SendPrintJob;
use App\Models\Printer;
use App\Models\PrintJob;
use App\Models\User;
use App\Services\PrintService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Queue\Jobs\FakeJob;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class PrintJobQueueTest extends TestCase
{
    use RefreshDatabase;

    private function bridgePrinter(): Printer
    {
        return Printer::query()->create([
            'name' => 'Caja',
            'kind' => PrinterKind::Cash,
            'driver' => PrinterDriver::Bridge,
            'bridge_url' => 'http://bridge.test/print',
            'bridge_token' => 'secret',
            'paper_size' => '80',
            'copies' => 1,
            'is_active' => true,
        ]);
    }

    public function test_enqueue_dispatches_a_background_job_instead_of_printing_inline(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->bridgePrinter();
        Queue::fake();
        Http::fake();

        $this->app->make(PrintService::class)->enqueue(
            'receipt',
            1,
            ['payment_id' => 1, 'amount' => 'Gs. 1.000'],
            PrinterKind::Cash,
        );

        $job = PrintJob::query()->firstOrFail();

        // Nada se envió todavía: el trabajo queda pendiente hasta que corra el job.
        Http::assertNothingSent();
        $this->assertSame(PrintJobStatus::Pending, $job->status);

        Queue::assertPushed(SendPrintJob::class, fn (SendPrintJob $dispatched): bool => $dispatched->printJobId === $job->id);
    }

    public function test_concurrent_claims_never_print_the_same_job_twice(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->bridgePrinter();
        Http::fake(['bridge.test/*' => Http::response(['ok' => true])]);

        $this->app->make(PrintService::class)->enqueue(
            'receipt',
            1,
            ['payment_id' => 1, 'amount' => 'Gs. 1.000'],
            PrinterKind::Cash,
        );

        $job = PrintJob::query()->firstOrFail();
        $service = $this->app->make(PrintService::class);

        // Simula un worker y el cron de respaldo procesando el mismo trabajo.
        $firstResult = $service->send($job->fresh());
        $secondResult = $service->send($job->fresh());

        Http::assertSentCount(1);
        $this->assertTrue($firstResult);
        $this->assertTrue($secondResult);
        $this->assertSame(PrintJobStatus::Printed, $job->fresh()->status);
    }

    public function test_job_releases_itself_with_increasing_backoff_until_attempts_are_exhausted(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->bridgePrinter();
        Http::fake(['bridge.test/*' => Http::response([], 500)]);

        $this->app->make(PrintService::class)->enqueue(
            'receipt',
            1,
            ['payment_id' => 1, 'amount' => 'Gs. 1.000'],
            PrinterKind::Cash,
        );
        $printJobId = PrintJob::query()->firstOrFail()->id;

        $attemptsToBackoff = [1 => 1, 2 => 5, 3 => 10];

        foreach ($attemptsToBackoff as $attempt => $expectedDelay) {
            $fakeJob = new FakeJob;
            $fakeJob->attempts = $attempt;

            (new SendPrintJob($printJobId))
                ->setJob($fakeJob)
                ->handle($this->app->make(PrintService::class));

            $this->assertTrue($fakeJob->isReleased(), "Attempt {$attempt} should release the job");
            $this->assertSame($expectedDelay, $fakeJob->releaseDelay);
            $this->assertSame(
                PrintJobStatus::Failed,
                PrintJob::query()->findOrFail($printJobId)->status,
                "Attempt {$attempt} should leave the job Failed",
            );
        }

        // En el último intento (tries=4) ya no se libera: queda Fallido definitivo.
        $fakeJob = new FakeJob;
        $fakeJob->attempts = 4;

        (new SendPrintJob($printJobId))
            ->setJob($fakeJob)
            ->handle($this->app->make(PrintService::class));

        $this->assertFalse($fakeJob->isReleased());
        $this->assertSame(PrintJobStatus::Failed, PrintJob::query()->findOrFail($printJobId)->status);
    }
}
