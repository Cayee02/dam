<?php

namespace App\Jobs;

use App\Enums\PrintJobStatus;
use App\Models\PrintJob;
use App\Services\PrintService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Envía un trabajo de impresión fuera de la transacción que lo generó.
 * handle() nunca lanza excepciones: un fallo de red no debe afectar el
 * pedido, el pago o la cancelación que lo originaron. Los reintentos se
 * programan con release() y backoff creciente en vez de dejar que el
 * worker reintente por una excepción.
 */
class SendPrintJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Backoff en segundos entre reintentos automáticos: 1 s, 5 s y 10 s. */
    public array $backoff = [1, 5, 10];

    /** Intento inicial + hasta 3 reintentos automáticos. */
    public int $tries = 4;

    public function __construct(public int $printJobId) {}

    public function handle(PrintService $service): void
    {
        $job = PrintJob::query()->find($this->printJobId);

        if (! $job || $job->status === PrintJobStatus::Printed) {
            return;
        }

        $printed = $service->send($job);

        if (! $printed && $this->attempts() < $this->tries) {
            $delay = $this->backoff[$this->attempts() - 1] ?? end($this->backoff);
            $this->release($delay);
        }
    }
}
