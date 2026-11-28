<?php

use App\Models\DiningTable;
use App\Models\TableQrCode;
use App\Services\TableQrService;
use Illuminate\Support\Facades\Gate;
use function Livewire\Volt\{computed, layout};

layout('layouts.admin');

$tables = computed(fn () => DiningTable::query()
    ->with('activeQr')
    ->where('is_active', true)
    ->orderBy('name')
    ->get());

$history = computed(fn () => TableQrCode::query()
    ->with('table')
    ->latest()
    ->limit(10)
    ->get());

$generate = function (int $tableId, TableQrService $service): void {
    Gate::authorize('manage-dining');

    $table = DiningTable::query()->findOrFail($tableId);
    $service->generate($table, auth()->user());

    $this->dispatch('toast', message: __('smart_dining.qr.generated'), type: 'success');
};

$generateAll = function (TableQrService $service): void {
    Gate::authorize('manage-dining');

    $count = $service->generateAll(auth()->user());

    $this->dispatch('toast', message: __('smart_dining.qr.generated_all').' ('.$count.')', type: 'success');
};

$revoke = function (int $id, TableQrService $service): void {
    Gate::authorize('manage-dining');

    $service->revoke(TableQrCode::query()->findOrFail($id), auth()->user());

    $this->dispatch('toast', message: __('smart_dining.qr.revoked'), type: 'success');
};

?>

<div>
    <div class="lr-page-header">
        <div>
            <span class="lr-eyebrow">{{ __('navigation.smart_dining') }}</span>
            <h2>{{ __('smart_dining.qr.title') }}</h2>
            <p>{{ __('smart_dining.qr.print_help') }}</p>
        </div>
        <div class="lr-inline">
            <a href="{{ route('dining.qr.pdf') }}" class="btn btn-soft btn-lg" target="_blank">
                <i class="bi bi-file-earmark-pdf"></i> {{ __('smart_dining.qr.pdf') }}
            </a>
            <button type="button" class="btn btn-primary btn-lg" wire:click="generateAll">
                <i class="bi bi-qr-code"></i> {{ __('smart_dining.qr.generate_all') }}
            </button>
        </div>
    </div>

    <section class="lr-card mb-4">
        <div class="lr-card__header">
            <h3><i class="bi bi-qr-code"></i> {{ __('smart_dining.qr.title') }}</h3>
            <span class="lr-badge">{{ $this->tables->count() }}</span>
        </div>
        <div class="lr-card__body">
            @if ($this->tables->isEmpty())
                <div class="lr-empty">
                    <span class="lr-empty__icon"><i class="bi bi-qr-code"></i></span>
                    <h3>{{ __('dining.tables.empty') }}</h3>
                </div>
            @else
                <div class="table-responsive lr-table-responsive">
                    <table class="table lr-table align-middle">
                        <thead>
                            <tr>
                                <th>{{ __('smart_dining.qr.table') }}</th>
                                <th>{{ __('smart_dining.qr.token') }}</th>
                                <th>{{ __('common.status') }}</th>
                                <th>{{ __('smart_dining.qr.scans') }}</th>
                                <th class="text-end">{{ __('common.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->tables as $table)
                                @php $qr = $table->activeQr; @endphp
                                <tr wire:key="qr-table-{{ $table->id }}">
                                    <td class="fw-bold">{{ $table->name }}</td>
                                    <td class="lr-text-small">
                                        @if ($qr)
                                            <code>{{ $qr->token }}</code>
                                        @else
                                            <span class="lr-text-muted">{{ __('smart_dining.qr.none') }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($qr)
                                            <span class="lr-badge {{ $qr->status->badgeClass() }}">{{ $qr->status->label() }}</span>
                                        @else
                                            <span class="lr-badge lr-badge--inactive">—</span>
                                        @endif
                                    </td>
                                    <td>{{ $qr?->scans_count ?? 0 }}</td>
                                    <td>
                                        <div class="d-flex justify-content-end gap-2">
                                            <button type="button" class="btn btn-soft btn-sm" wire:click="generate({{ $table->id }})">
                                                <i class="bi bi-qr-code"></i> {{ $qr ? __('smart_dining.qr.regenerate') : __('smart_dining.qr.generate') }}
                                            </button>
                                            @if ($qr)
                                                <a href="{{ route('dining.qr.png', $qr) }}" class="btn btn-soft btn-sm" target="_blank">
                                                    <i class="bi bi-download"></i> {{ __('smart_dining.qr.download') }}
                                                </a>
                                                <button type="button" class="btn btn-outline-danger btn-sm"
                                                    wire:click="revoke({{ $qr->id }})"
                                                    wire:confirm="{{ __('smart_dining.qr.revoke_confirm') }}">
                                                    <i class="bi bi-x-circle"></i>
                                                </button>
                                            @endif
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

    @if ($this->history->isNotEmpty())
        <section class="lr-card">
            <div class="lr-card__header"><h3><i class="bi bi-clock-history"></i> {{ __('smart_dining.qr.history') }}</h3></div>
            <div class="lr-card__body">
                <div class="table-responsive lr-table-responsive">
                    <table class="table lr-table align-middle">
                        <thead>
                            <tr>
                                <th>{{ __('smart_dining.qr.table') }}</th>
                                <th>{{ __('common.status') }}</th>
                                <th>{{ __('smart_dining.qr.scans') }}</th>
                                <th>{{ __('smart_dining.qr.last_scan') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->history as $item)
                                <tr>
                                    <td>{{ $item->table?->name ?? '—' }}</td>
                                    <td><span class="lr-badge {{ $item->status->badgeClass() }}">{{ $item->status->label() }}</span></td>
                                    <td>{{ $item->scans_count }}</td>
                                    <td>{{ $item->last_scanned_at?->translatedFormat('d M H:i') ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    @endif
</div>
