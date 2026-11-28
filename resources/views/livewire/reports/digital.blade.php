<?php

use App\Services\DigitalAnalyticsService;
use function Livewire\Volt\{computed, layout, state};

layout('layouts.admin');

state([
    'from' => fn () => now()->startOfMonth()->toDateString(),
    'to' => fn () => now()->toDateString(),
]);

$data = computed(fn (): array => app(DigitalAnalyticsService::class)->summary(
    \Carbon\Carbon::parse($this->from),
    \Carbon\Carbon::parse($this->to),
));

$clearFilters = function (): void {
    $this->from = now()->startOfMonth()->toDateString();
    $this->to = now()->toDateString();
};

?>

<div>
    <div class="lr-page-header">
        <div>
            <span class="lr-eyebrow">{{ __('navigation.reports') }}</span>
            <h2>{{ __('digital_analytics.title') }}</h2>
            <p>{{ __('digital_analytics.subtitle') }}</p>
        </div>
        <button type="button" class="btn btn-soft btn-lg" onclick="window.print()">
            <i class="bi bi-printer"></i> {{ __('reports.actions.print') }}
        </button>
    </div>

    <section class="lr-card mb-4">
        <div class="lr-card__body">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-4">
                    <label class="form-label" for="digital-from">{{ __('digital_analytics.fields.from') }}</label>
                    <input id="digital-from" type="date" wire:model.live="from" class="form-control">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label" for="digital-to">{{ __('digital_analytics.fields.to') }}</label>
                    <input id="digital-to" type="date" wire:model.live="to" class="form-control">
                </div>
                <div class="col-12 col-md-4">
                    <button type="button" class="btn btn-soft w-100" wire:click="clearFilters">
                        <i class="bi bi-arrow-counterclockwise"></i> {{ __('reports.filters.clear') }}
                    </button>
                </div>
            </div>
        </div>
    </section>

    @if ($this->data['scans'] + $this->data['orders'] + $this->data['requests'] === 0)
        <div class="lr-card">
            <div class="lr-card__body lr-empty">
                <span class="lr-empty__icon"><i class="bi bi-graph-up"></i></span>
                <h3>{{ __('digital_analytics.empty') }}</h3>
                <p>{{ __('digital_analytics.empty_hint') }}</p>
            </div>
        </div>
    @else
        <section class="row g-3 mb-4">
            <div class="col-12 col-md-6 col-xl-3">
                <div class="lr-stat">
                    <span class="lr-stat__icon"><i class="bi bi-qr-code"></i></span>
                    <div>
                        <p class="lr-stat__label">{{ __('digital_analytics.stats.scans') }}</p>
                        <p class="lr-stat__value">{{ $this->data['scans'] }}</p>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-6 col-xl-3">
                <div class="lr-stat">
                    <span class="lr-stat__icon is-secondary"><i class="bi bi-journal-text"></i></span>
                    <div>
                        <p class="lr-stat__label">{{ __('digital_analytics.stats.orders') }}</p>
                        <p class="lr-stat__value">{{ $this->data['orders'] }}</p>
                        <p class="lr-stat__hint">{{ __('digital_analytics.stats.confirmed') }}: {{ $this->data['confirmations'] }}</p>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-6 col-xl-3">
                <div class="lr-stat">
                    <span class="lr-stat__icon is-accent"><i class="bi bi-bell"></i></span>
                    <div>
                        <p class="lr-stat__label">{{ __('digital_analytics.stats.requests') }}</p>
                        <p class="lr-stat__value">{{ $this->data['requests'] }}</p>
                        <p class="lr-stat__hint">
                            {{ __('digital_analytics.stats.avg_attention') }}:
                            {{ $this->data['avg_attention_minutes'] ?? '—' }} {{ __('digital_analytics.minutes') }}
                        </p>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-6 col-xl-3">
                <div class="lr-stat">
                    <span class="lr-stat__icon is-info"><i class="bi bi-arrow-repeat"></i></span>
                    <div>
                        <p class="lr-stat__label">{{ __('digital_analytics.stats.conversion') }}</p>
                        <p class="lr-stat__value">{{ $this->data['conversion'] ?? '—' }}{{ $this->data['conversion'] !== null ? '%' : '' }}</p>
                        <p class="lr-stat__hint">{{ __('digital_analytics.stats.conversion_hint') }}</p>
                    </div>
                </div>
            </div>
        </section>

        <div class="row g-4 mb-4">
            <div class="col-12 col-xl-7">
                <section class="lr-card h-100">
                    <div class="lr-card__header"><h3>{{ __('digital_analytics.by_day') }}</h3></div>
                    <div class="lr-card__body">
                        <div class="table-responsive lr-table-responsive">
                            <table class="table lr-table align-middle">
                                <thead>
                                    <tr>
                                        <th>{{ __('digital_analytics.fields.date') }}</th>
                                        <th>{{ __('digital_analytics.stats.scans') }}</th>
                                        <th>{{ __('digital_analytics.stats.orders') }}</th>
                                        <th>{{ __('digital_analytics.stats.requests') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($this->data['by_day'] as $row)
                                        <tr>
                                            <td class="fw-semibold">{{ $row['date'] }}</td>
                                            <td>{{ $row['scans'] }}</td>
                                            <td>{{ $row['orders'] }}</td>
                                            <td>{{ $row['requests'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>
            </div>
            <div class="col-12 col-xl-5">
                <section class="lr-card h-100">
                    <div class="lr-card__header"><h3>{{ __('digital_analytics.by_table') }}</h3></div>
                    <div class="lr-card__body">
                        <div class="table-responsive lr-table-responsive">
                            <table class="table lr-table align-middle">
                                <thead>
                                    <tr>
                                        <th>{{ __('service_requests.table') }}</th>
                                        <th>{{ __('digital_analytics.stats.scans') }}</th>
                                        <th>{{ __('digital_analytics.stats.orders') }}</th>
                                        <th>{{ __('digital_analytics.stats.requests') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($this->data['by_table'] as $row)
                                        <tr>
                                            <td class="fw-semibold">{{ $row['table'] }}</td>
                                            <td>{{ $row['scans'] }}</td>
                                            <td>{{ $row['orders'] }}</td>
                                            <td>{{ $row['requests'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-12 col-xl-6">
                <section class="lr-card h-100">
                    <div class="lr-card__header"><h3>{{ __('digital_analytics.by_request_type') }}</h3></div>
                    <div class="lr-card__body">
                        @if ($this->data['by_request_type'] === [])
                            <p class="lr-text-muted mb-0">{{ __('reports.empty') }}</p>
                        @else
                            <div class="table-responsive lr-table-responsive">
                                <table class="table lr-table align-middle">
                                    <thead>
                                        <tr>
                                            <th>{{ __('service_requests.kind') }}</th>
                                            <th>{{ __('reports.fields.count') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($this->data['by_request_type'] as $row)
                                            <tr>
                                                <td class="fw-semibold">{{ $row['label'] }}</td>
                                                <td>{{ $row['total'] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </section>
            </div>
            <div class="col-12 col-xl-6">
                <section class="lr-card h-100">
                    <div class="lr-card__header"><h3>{{ __('digital_analytics.by_order_status') }}</h3></div>
                    <div class="lr-card__body">
                        @if ($this->data['by_order_status'] === [])
                            <p class="lr-text-muted mb-0">{{ __('reports.empty') }}</p>
                        @else
                            <div class="table-responsive lr-table-responsive">
                                <table class="table lr-table align-middle">
                                    <thead>
                                        <tr>
                                            <th>{{ __('service_requests.state') }}</th>
                                            <th>{{ __('reports.fields.count') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($this->data['by_order_status'] as $row)
                                            <tr>
                                                <td class="fw-semibold">{{ $row['label'] }}</td>
                                                <td>{{ $row['total'] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </section>
            </div>
        </div>

        <p class="lr-text-small lr-text-muted mt-4">{{ __('digital_analytics.source_hint') }}</p>
    @endif
</div>
