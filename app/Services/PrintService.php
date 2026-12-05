<?php

namespace App\Services;

use App\Enums\PrinterDriver;
use App\Enums\PrinterKind;
use App\Enums\PrintJobStatus;
use App\Enums\PrintStatus;
use App\Jobs\SendPrintJob;
use App\Models\KitchenTicket;
use App\Models\Printer;
use App\Models\PrintJob;
use App\Models\RestaurantProfile;
use App\Services\Export\EscPos;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class PrintService
{
    /**
     * Encola el trabajo en todas las impresoras activas correspondientes.
     * Los trabajos de red/bridge se despachan a un job en segundo plano
     * (nunca dentro de la transacción que llama a este método); los del
     * navegador quedan pendientes para imprimirse desde la cola.
     */
    public function enqueue(
        string $type,
        int $referenceId,
        array $payload,
        PrinterKind $kind,
        ?int $stationId = null,
    ): int {
        $printers = Printer::query()
            ->where('is_active', true)
            ->where('kind', $kind->value)
            ->when($kind === PrinterKind::Kitchen, function ($query) use ($stationId): void {
                $query->where(function ($query) use ($stationId): void {
                    $query->whereNull('kitchen_station_id');

                    if ($stationId) {
                        $query->orWhere('kitchen_station_id', $stationId);
                    }
                });
            })
            ->get();

        $count = 0;

        foreach ($printers as $printer) {
            $job = PrintJob::query()->create([
                'printer_id' => $printer->id,
                'type' => $type,
                'reference_id' => $referenceId,
                'payload' => $payload,
                'status' => PrintJobStatus::Pending,
                'created_by' => auth()->id(),
            ]);

            $count++;

            if ($printer->driver !== PrinterDriver::Browser) {
                SendPrintJob::dispatch($job->id);
            }
        }

        return $count;
    }

    public function retry(PrintJob $job): void
    {
        if ($job->printer->driver === PrinterDriver::Browser) {
            return;
        }

        $this->send($job->fresh());
    }

    public function processQueue(int $limit = 50): array
    {
        $jobs = PrintJob::query()
            ->with('printer')
            ->where('status', PrintJobStatus::Pending)
            ->limit($limit)
            ->get();

        $sent = 0;
        $failed = 0;

        foreach ($jobs as $job) {
            if ($job->printer->driver === PrinterDriver::Browser) {
                continue;
            }

            $this->send($job);
            $job->fresh()->status === PrintJobStatus::Printed ? $sent++ : $failed++;
        }

        return ['processed' => $jobs->count(), 'sent' => $sent, 'failed' => $failed];
    }

    /**
     * Intenta enviar un trabajo a su impresora. Devuelve si se imprimió.
     * Nunca lanza excepciones: el llamador decide si reintenta.
     *
     * Usa una actualización atómica (claim) para que un worker en segundo
     * plano y el comando de cola (`app:process-print-queue`) nunca envíen
     * el mismo trabajo dos veces si corren al mismo tiempo.
     */
    public function send(PrintJob $job): bool
    {
        if (! $this->claim($job)) {
            return $job->fresh()->status === PrintJobStatus::Printed;
        }

        // claim() actualiza la fila con una consulta aparte: refrescamos el
        // modelo para que Eloquent detecte correctamente los cambios que
        // siguen (si no, compara contra el estado anterior a la reserva).
        $job->refresh();

        $printer = $job->printer;
        $width = ($printer->paper_size ?? '80') === '80' ? 48 : 32;
        $utf8 = (bool) (RestaurantProfile::current()->salesPrintSettings()['espos_utf8'] ?? false);
        $bytes = EscPos::build($this->lines($job), $width, (int) ($printer->copies ?? 1), $utf8);

        try {
            match ($printer->driver) {
                PrinterDriver::Network => $this->sendNetwork($printer, $bytes),
                PrinterDriver::Bridge => $this->sendBridge($printer, $bytes),
                PrinterDriver::Browser => null,
            };

            $job->update([
                'status' => PrintJobStatus::Printed,
                'error' => null,
                'attempts' => $job->attempts + 1,
                'printed_at' => now(),
            ]);
            $this->syncKitchenTicket($job, true, null);

            return true;
        } catch (Throwable $exception) {
            $message = mb_strimwidth($exception->getMessage(), 0, 240, '…');
            $job->update([
                'status' => PrintJobStatus::Failed,
                'error' => $message,
                'attempts' => $job->attempts + 1,
            ]);
            $this->syncKitchenTicket($job, false, $message);

            return false;
        }
    }

    /**
     * Reserva el trabajo de forma atómica antes de intentar imprimirlo.
     * Si otro proceso ya lo tomó (worker/cron superpuestos), no hace nada.
     */
    protected function claim(PrintJob $job): bool
    {
        $claimed = PrintJob::query()
            ->whereKey($job->id)
            ->whereIn('status', [PrintJobStatus::Pending, PrintJobStatus::Failed])
            ->update(['status' => PrintJobStatus::Sending]);

        return $claimed > 0;
    }

    /**
     * Refleja en la comanda el resultado real del envío a la impresora.
     * La comanda sigue visible en /kitchen aunque la impresión falle.
     */
    protected function syncKitchenTicket(PrintJob $job, bool $printed, ?string $error): void
    {
        if ($job->type !== 'kitchen') {
            return;
        }

        $ticket = KitchenTicket::query()->find($job->reference_id);

        if (! $ticket) {
            return;
        }

        $ticket->update($printed
            ? ['print_status' => PrintStatus::Printed, 'printed_at' => now(), 'print_error' => null]
            : ['print_status' => PrintStatus::Failed, 'print_error' => $error]);
    }

    protected function sendNetwork(Printer $printer, string $bytes): void
    {
        $errno = 0;
        $error = '';
        $socket = @fsockopen((string) $printer->host, (int) $printer->port, $errno, $error, 2);

        if (! $socket) {
            throw new RuntimeException($error !== '' ? $error : 'No se pudo conectar con la impresora.');
        }

        try {
            fwrite($socket, $bytes);
        } finally {
            fclose($socket);
        }
    }

    protected function sendBridge(Printer $printer, string $bytes): void
    {
        if (! $printer->bridge_url) {
            throw new RuntimeException('La impresora no tiene URL de bridge.');
        }

        $response = Http::timeout(4)
            ->withToken((string) $printer->bridge_token)
            ->post($printer->bridge_url, [
                'printer' => $printer->name,
                'bytes' => base64_encode($bytes),
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('El bridge respondió '.$response->status());
        }
    }

    /**
     * @return array<int, array{type: string, text?: string, lines?: int}>
     */
    protected function lines(PrintJob $job): array
    {
        $data = $job->payload ?? [];
        $labels = app(PrintTextService::class);

        if ($job->type === 'kitchen_cancel') {
            return [
                ['type' => 'center', 'text' => ''],
                ['type' => 'bold', 'text' => ''],
                ['type' => 'center', 'text' => mb_strtoupper($labels->label('refunds.cancelled'))],
                ['type' => 'normal', 'text' => ''],
                ['type' => 'text', 'text' => trim($labels->menuCode($data['menu_code'] ?? null).' '.(string) ($data['code'] ?? ''))],
                ['type' => 'text', 'text' => ($data['table'] ?? '').' · '.($data['time'] ?? '')],
                ['type' => 'rule', 'text' => ''],
                ['type' => 'text', 'text' => (string) ($data['reason'] ?? '')],
                ['type' => 'rule', 'text' => ''],
                ['type' => 'text', 'text' => $labels->label('printers.kitchen_notice')],
                ['type' => 'cut', 'text' => ''],
            ];
        }

        if ($job->type === 'kitchen') {
            $lines = [
                ['type' => 'center', 'text' => ''],
                ['type' => 'bold', 'text' => ''],
                ['type' => 'center', 'text' => (string) ($data['code'] ?? 'COMANDA')],
                ...(! empty($data['copy']) ? [['type' => 'center', 'text' => $labels->label('kitchen.labels.copy')]] : []),
                ['type' => 'normal', 'text' => ''],
                ['type' => 'text', 'text' => $labels->label('printers.ticket').': '.($data['code'] ?? '')],
                ['type' => 'text', 'text' => $labels->label('kitchen.labels.table').': '.($data['table'] ?? '').' · '.$labels->label('kitchen.labels.guests').': '.($data['guests'] ?? '')],
                ['type' => 'text', 'text' => (string) ($data['time'] ?? '')],
                ['type' => 'rule', 'text' => ''],
            ];

            foreach ($data['items'] ?? [] as $item) {
                $lines[] = ['type' => 'bold', 'text' => ''];
                $menuCode = $labels->menuCode($item['menu_code'] ?? null);
                $lines[] = ['type' => 'text', 'text' => ($menuCode !== '' ? $menuCode.' ' : '').($item['quantity'] ?? '1').' x '.($item['name'] ?? '')];
                $lines[] = ['type' => 'normal', 'text' => ''];

                if (! empty($item['note'])) {
                    $lines[] = ['type' => 'text', 'text' => '  * '.$item['note']];
                }
            }

            $lines[] = ['type' => 'rule', 'text' => ''];
            $lines[] = ['type' => 'text', 'text' => __('printers.kitchen_notice')];
            $lines[] = ['type' => 'cut', 'text' => ''];

            return $lines;
        }

        $lines = [
            ['type' => 'center', 'text' => (string) ($data['restaurant'] ?? '')],
            ['type' => 'center', 'text' => (string) ($data['address'] ?? '')],
            ['type' => 'center', 'text' => (string) ($data['phone'] ?? '')],
            ['type' => 'rule', 'text' => ''],
            ['type' => 'text', 'text' => $labels->label('printers.ticket').': '.($data['payment_id'] ?? '')],
            ['type' => 'text', 'text' => (string) ($data['date'] ?? '')],
            ['type' => 'rule', 'text' => ''],
            ['type' => 'text', 'text' => $labels->label('printers.method').': '.($data['method'] ?? '')],
            ['type' => 'bold', 'text' => ''],
            ['type' => 'double', 'text' => ''],
            ['type' => 'text', 'text' => $labels->label('printers.total').': '.($data['amount'] ?? '')],
            ['type' => 'size-normal', 'text' => ''],
            ['type' => 'normal', 'text' => ''],
            ['type' => 'rule', 'text' => ''],
        ];

        foreach ($data['equivalents'] ?? [] as $equivalent) {
            $lines[] = ['type' => 'text', 'text' => '= '.$equivalent];
        }

        if (! empty($data['footer'])) {
            $lines[] = ['type' => 'center', 'text' => (string) $data['footer']];
        }

        $lines[] = ['type' => 'text', 'text' => $labels->label('printers.not_fiscal')];
        $lines[] = ['type' => 'cut', 'text' => ''];

        return $lines;
    }
}
