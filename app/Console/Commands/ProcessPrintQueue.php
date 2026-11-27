<?php

namespace App\Console\Commands;

use App\Services\PrintService;
use Illuminate\Console\Command;

class ProcessPrintQueue extends Command
{
    protected $signature = 'app:process-print-queue {--limit=50}';

    protected $description = 'Procesa los trabajos de impresión pendientes (red o bridge)';

    public function handle(PrintService $service): int
    {
        $result = $service->processQueue((int) $this->option('limit'));

        $this->info(sprintf(
            'Procesados: %d · enviados: %d · fallidos: %d',
            $result['processed'],
            $result['sent'],
            $result['failed'],
        ));

        return self::SUCCESS;
    }
}
