<?php

use App\Enums\PrinterDriver;
use App\Enums\PrinterKind;
use App\Enums\PrintJobStatus;
use App\Models\KitchenStation;
use App\Models\Printer;
use App\Models\PrintJob;
use App\Services\AuditLogger;
use App\Services\PrintService;
use Illuminate\Support\Facades\Gate;
use function Livewire\Volt\{computed, layout, state};

layout('layouts.admin');

state([
    'formId' => null,
    'name' => '',
    'kind' => 'cash',
    'driver' => 'network',
    'host' => '',
    'port' => 9100,
    'bridge_url' => '',
    'bridge_token' => '',
    'kitchen_station_id' => '',
    'paper_size' => '80',
    'copies' => 1,
    'is_active' => true,
    'message' => '',
    'messageType' => 'success',
]);

$printers = computed(fn () => Printer::query()->with('station')->orderBy('kind')->orderBy('name')->get());
$stations = computed(fn () => KitchenStation::query()->with('translations')->where('is_active', true)->orderBy('sort_order')->get());
$jobs = computed(fn () => PrintJob::query()->with('printer')->latest()->limit(25)->get());

$resetForm = function (): void {
    $this->reset([
        'formId', 'name', 'kind', 'driver', 'host', 'port', 'bridge_url',
        'bridge_token', 'kitchen_station_id', 'paper_size', 'copies', 'is_active',
    ]);
    $this->port = 9100;
    $this->paper_size = '80';
    $this->copies = 1;
    $this->is_active = true;
};

$edit = function (int $id): void {
    Gate::authorize('manage-settings');

    $printer = Printer::query()->findOrFail($id);

    $this->formId = $printer->id;
    $this->name = $printer->name;
    $this->kind = $printer->kind->value;
    $this->driver = $printer->driver->value;
    $this->host = (string) $printer->host;
    $this->port = (int) $printer->port;
    $this->bridge_url = (string) $printer->bridge_url;
    $this->bridge_token = (string) $printer->bridge_token;
    $this->kitchen_station_id = $printer->kitchen_station_id ? (string) $printer->kitchen_station_id : '';
    $this->paper_size = (string) $printer->paper_size;
    $this->copies = (int) $printer->copies;
    $this->is_active = (bool) $printer->is_active;
};

$save = function (AuditLogger $audit): void {
    Gate::authorize('manage-settings');

    $this->validate([
        'name' => ['required', 'string', 'max:80'],
        'kind' => ['required', 'in:'.implode(',', array_column(PrinterKind::cases(), 'value'))],
        'driver' => ['required', 'in:'.implode(',', array_column(PrinterDriver::cases(), 'value'))],
        'host' => ['nullable', 'string', 'max:150'],
        'port' => ['required', 'integer', 'min:1', 'max:65535'],
        'bridge_url' => ['nullable', 'url'],
        'bridge_token' => ['nullable', 'string', 'max:255'],
        'kitchen_station_id' => ['nullable', 'exists:kitchen_stations,id'],
        'paper_size' => ['required', 'in:80,58'],
        'copies' => ['required', 'integer', 'min:1', 'max:3'],
    ]);

    if ($this->driver === 'network' && blank($this->host)) {
        $this->addError('host', __('printers.host').' · requerido');

        return;
    }

    if ($this->driver === 'bridge' && blank($this->bridge_url)) {
        $this->addError('bridge_url', __('printers.bridge_url').' · requerido');

        return;
    }

    $data = [
        'name' => $this->name,
        'kind' => $this->kind,
        'driver' => $this->driver,
        'host' => $this->driver === 'network' ? $this->host : null,
        'port' => $this->driver === 'network' ? (int) $this->port : 9100,
        'bridge_url' => $this->driver === 'bridge' ? $this->bridge_url : null,
        'bridge_token' => $this->driver === 'bridge' ? $this->bridge_token : null,
        'kitchen_station_id' => $this->kind === 'kitchen' && $this->kitchen_station_id !== '' ? (int) $this->kitchen_station_id : null,
        'paper_size' => $this->paper_size,
        'copies' => (int) $this->copies,
        'is_active' => (bool) $this->is_active,
        'created_by' => auth()->id(),
    ];

    $printer = $this->formId ? Printer::query()->findOrFail($this->formId) : new Printer();
    $creating = $printer->doesntExist();
    $old = $creating ? [] : $printer->toArray();
    $printer->fill($data)->save();

    $audit->log(
        \App\Enums\AuditEvent::CatalogChanged,
        $printer,
        $old,
        $printer->toArray(),
        description: ($creating ? 'Printer created: ' : 'Printer updated: ').$printer->name,
    );

    $this->messageType = 'success';
    $this->message = __('printers.saved');
    $this->dispatch('toast', message: $this->message, type: 'success');
    $this->resetForm();
};

$delete = function (int $id, AuditLogger $audit): void {
    Gate::authorize('manage-settings');

    $printer = Printer::query()->findOrFail($id);
    $printer->delete();

    $audit->log(\App\Enums\AuditEvent::CatalogChanged, description: 'Printer deleted: '.$printer->name);

    $this->messageType = 'success';
    $this->message = __('printers.deleted');
    $this->dispatch('toast', message: $this->message, type: 'success');
};

$test = function (int $id, PrintService $service): void {
    Gate::authorize('manage-settings');

    $printer = Printer::query()->findOrFail($id);
    $job = PrintJob::query()->create([
        'printer_id' => $printer->id,
        'type' => 'receipt',
        'payload' => [
            'payment_id' => 'TEST',
            'restaurant' => \App\Models\RestaurantProfile::current()->commercial_name,
            'address' => '',
            'phone' => '',
            'method' => __('printers.test'),
            'amount' => 'Gs. 0',
            'date' => now()->translatedFormat('d/m H:i'),
            'equivalents' => [],
            'footer' => __('printers.test'),
        ],
        'status' => PrintJobStatus::Pending,
        'created_by' => auth()->id(),
    ]);

    if ($printer->driver !== PrinterDriver::Browser) {
        $service->retry($job);
    }

    $ok = $job->fresh()->status === PrintJobStatus::Printed || $printer->driver === PrinterDriver::Browser;

    $this->messageType = $ok ? 'success' : 'danger';
    $this->message = $ok ? __('printers.test_sent') : __('printers.test_failed');
    $this->dispatch('toast', message: $this->message, type: $this->messageType);
};

$retryJob = function (int $id, PrintService $service): void {
    Gate::authorize('manage-settings');

    $job = PrintJob::query()->findOrFail($id);
    $service->retry($job);

    $ok = $job->fresh()->status === PrintJobStatus::Printed;

    $this->messageType = $ok ? 'success' : 'danger';
    $this->message = $ok ? __('printers.test_sent') : __('printers.test_failed');
    $this->dispatch('toast', message: $this->message, type: $this->messageType);
};

?>

<div>
    <div class="lr-page-header">
        <div>
            <span class="lr-eyebrow">{{ __('navigation.settings') }}</span>
            <h2>{{ __('printers.title') }}</h2>
            <p>{{ __('printers.subtitle') }}</p>
        </div>
        <span class="lr-badge lr-badge--active"><i class="bi bi-printer"></i> {{ __('printers.target_printer') }}</span>
    </div>

    @if ($message)
        <div class="lr-alert {{ $messageType === 'danger' ? 'lr-alert--danger' : '' }} mb-4" role="status">
            <span>{{ $message }}</span>
        </div>
    @endif

    <section class="lr-card mb-4">
        <div class="lr-card__header">
            <div>
                <h3>{{ $formId ? __('printers.edit') : __('printers.new') }}</h3>
                <p>{{ __('printers.note_network') }}</p>
            </div>
            @if ($formId)
                <button type="button" class="btn btn-soft btn-sm" wire:click="resetForm">{{ __('common.cancel') }}</button>
            @endif
        </div>
        <div class="lr-card__body">
            <div class="lr-form-grid">
                <div>
                    <label class="form-label" for="printer-name">{{ __('printers.name') }}</label>
                    <input id="printer-name" type="text" wire:model="name" class="form-control @error('name') is-invalid @enderror" placeholder="Caja principal">
                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label class="form-label" for="printer-kind">{{ __('printers.kind') }}</label>
                    <select id="printer-kind" wire:model.live="kind" class="form-select">
                        <option value="cash">{{ __('printers.kind_cash') }}</option>
                        <option value="kitchen">{{ __('printers.kind_kitchen') }}</option>
                    </select>
                </div>
                <div>
                    <label class="form-label" for="printer-driver">{{ __('printers.driver') }}</label>
                    <select id="printer-driver" wire:model.live="driver" class="form-select">
                        @foreach (PrinterDriver::cases() as $option)
                            <option value="{{ $option->value }}">{{ $option->label() }}</option>
                        @endforeach
                    </select>
                </div>
                @if ($kind === 'kitchen')
                    <div>
                        <label class="form-label" for="printer-station">{{ __('printers.station') }}</label>
                        <select id="printer-station" wire:model="kitchen_station_id" class="form-select">
                            <option value="">—</option>
                            @foreach ($this->stations as $station)
                                <option value="{{ $station->id }}">{{ $station->translate('name') }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                @if ($driver === 'network')
                    <div>
                        <label class="form-label" for="printer-host">{{ __('printers.host') }}</label>
                        <input id="printer-host" type="text" wire:model="host" class="form-control @error('host') is-invalid @enderror" placeholder="192.168.1.50">
                        @error('host') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label class="form-label" for="printer-port">{{ __('printers.port') }}</label>
                        <input id="printer-port" type="number" wire:model="port" class="form-control @error('port') is-invalid @enderror">
                        @error('port') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                @elseif ($driver === 'bridge')
                    <div>
                        <label class="form-label" for="printer-bridge-url">{{ __('printers.bridge_url') }}</label>
                        <input id="printer-bridge-url" type="url" wire:model="bridge_url" class="form-control @error('bridge_url') is-invalid @enderror" placeholder="http://127.0.0.1:9191/print">
                        @error('bridge_url') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label class="form-label" for="printer-bridge-token">{{ __('printers.bridge_token') }}</label>
                        <input id="printer-bridge-token" type="password" wire:model="bridge_token" class="form-control">
                    </div>
                @else
                    <div class="is-full">
                        <p class="lr-text-small lr-text-muted mb-0">{{ __('printers.note_browser') }}</p>
                    </div>
                @endif
                <div>
                    <label class="form-label" for="printer-paper">{{ __('printers.paper') }}</label>
                    <select id="printer-paper" wire:model="paper_size" class="form-select">
                        <option value="80">80 mm</option>
                        <option value="58">58 mm</option>
                    </select>
                </div>
                <div>
                    <label class="form-label" for="printer-copies">{{ __('printers.copies') }}</label>
                    <input id="printer-copies" type="number" min="1" max="3" wire:model="copies" class="form-control">
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-3">
                <button type="button" class="btn btn-soft" wire:click="resetForm">{{ __('common.cancel') }}</button>
                <button type="button" class="btn btn-primary" wire:click="save" wire:loading.attr="disabled">
                    <i class="bi bi-check2-circle"></i> {{ __('printers.save') }}
                </button>
            </div>
        </div>
    </section>

    <section class="lr-card mb-4">
        <div class="lr-card__header">
            <div><h3><i class="bi bi-hdd-network"></i> {{ __('printers.title') }}</h3></div>
            <span class="lr-badge">{{ $this->printers->count() }}</span>
        </div>
        <div class="lr-card__body">
            @if ($this->printers->isEmpty())
                <p class="lr-text-muted mb-0">{{ __('printers.empty_printers') }}</p>
            @else
                <div class="table-responsive lr-table-responsive">
                    <table class="table lr-table align-middle">
                        <thead>
                            <tr>
                                <th>{{ __('printers.name') }}</th>
                                <th>{{ __('printers.kind') }}</th>
                                <th>{{ __('printers.driver') }}</th>
                                <th>{{ __('printers.host') }}</th>
                                <th>{{ __('printers.paper') }}</th>
                                <th class="text-end">{{ __('common.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->printers as $printer)
                                <tr wire:key="printer-{{ $printer->id }}">
                                    <td class="fw-semibold">{{ $printer->name }}</td>
                                    <td>{{ $printer->kind->label() }}</td>
                                    <td>{{ $printer->driver->label() }}</td>
                                    <td class="lr-text-small">{{ $printer->endpoint() }}</td>
                                    <td>{{ $printer->paper_size }} mm · {{ $printer->copies }}×</td>
                                    <td>
                                        <div class="d-flex justify-content-end gap-2">
                                            <button type="button" class="btn btn-soft btn-sm" wire:click="test({{ $printer->id }})">
                                                <i class="bi bi-printer"></i> {{ __('printers.test') }}
                                            </button>
                                            <button type="button" class="btn btn-soft btn-sm" wire:click="edit({{ $printer->id }})">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <button type="button" class="btn btn-outline-danger btn-sm" wire:click="delete({{ $printer->id }})"
                                                wire:confirm="{{ __('common.confirm') }}: {{ $printer->name }}?">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>

    <section class="lr-card">
        <div class="lr-card__header">
            <div>
                <h3><i class="bi bi-list-check"></i> {{ __('printers.queue') }}</h3>
                <p>{{ __('printers.note_bridge') }}</p>
            </div>
            <span class="lr-badge">{{ $this->jobs->count() }}</span>
        </div>
        <div class="lr-card__body">
            @if ($this->jobs->isEmpty())
                <p class="lr-text-muted mb-0">{{ __('printers.empty_jobs') }}</p>
            @else
                <div class="table-responsive lr-table-responsive">
                    <table class="table lr-table align-middle">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>{{ __('printers.name') }}</th>
                                <th>{{ __('printers.kind') }}</th>
                                <th>{{ __('printers.reference') }}</th>
                                <th>{{ __('printers.attempts') }}</th>
                                <th>{{ __('printers.error') }}</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->jobs as $job)
                                <tr wire:key="job-{{ $job->id }}">
                                    <td>{{ $job->id }}</td>
                                    <td class="fw-semibold">{{ $job->printer->name }}</td>
                                    <td><span class="lr-badge {{ $job->status->badgeClass() }}">{{ $job->status->label() }}</span></td>
                                    <td>{{ $job->type }} #{{ $job->reference_id }}</td>
                                    <td>{{ $job->attempts }}</td>
                                    <td class="lr-text-small lr-text-muted">{{ $job->error ? \Illuminate\Support\Str::limit($job->error, 60) : '—' }}</td>
                                    <td>
                                        @if ($job->status !== PrintJobStatus::Printed && $job->printer->driver !== PrinterDriver::Browser)
                                            <button type="button" class="btn btn-soft btn-sm" wire:click="retryJob({{ $job->id }})">
                                                <i class="bi bi-arrow-clockwise"></i> {{ __('printers.retry') }}
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>
</div>
