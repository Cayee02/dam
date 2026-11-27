<?php

use App\Services\ReportService;
use App\Support\Money;
use function Livewire\Volt\{computed, layout, state};

layout('layouts.admin');

state(['date' => fn () => now()->toDateString()]);

$data = computed(fn () => app(ReportService::class)->daily(\Carbon\Carbon::parse($this->date)));

$clearFilters = function (): void {
    $this->date = now()->toDateString();
};

?>

<div>
    <div class="lr-page-header">
        <div>
            <span class="lr-eyebrow">{{ __('navigation.reports') }}</span>
            <h2>{{ __('reports.daily.title') }}</h2>
            <p>{{ __('reports.daily.subtitle') }}</p>
        </div>
        <button type="button" class="btn btn-soft btn-lg" onclick="window.print()">
            <i class="bi bi-printer"></i> {{ __('reports.actions.print') }}
        </button>
    </div>

    <section class="lr-card mb-4">
        <div class="lr-card__body">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-4">
                    <label class="form-label" for="report-date">{{ __('reports.fields.date') }}</label>
                    <input id="report-date" type="date" wire:model.live="date" class="form-control">
                </div>
                <div class="col-12 col-md-3">
                    <button type="button" class="btn btn-soft w-100" wire:click="clearFilters">
                        <i class="bi bi-arrow-counterclockwise"></i> {{ __('reports.filters.clear') }}
                    </button>
                </div>
            </div>
        </div>
    </section>

    <section class="row g-3 mb-4">
        <div class="col-12 col-md-6 col-xl-3">
            <div class="lr-stat">
                <span class="lr-stat__icon"><i class="bi bi-cash-stack"></i></span>
                <div>
                    <p class="lr-stat__label">{{ __('reports.daily.gross') }}</p>
                    <p class="lr-stat__value">{{ Money::format($this->data['gross']) }}</p>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-6 col-xl-3">
            <div class="lr-stat">
                <span class="lr-stat__icon is-secondary"><i class="bi bi-arrow-repeat"></i></span>
                <div>
                    <p class="lr-stat__label">{{ __('reports.daily.refunds') }}</p>
                    <p class="lr-stat__value">{{ Money::format($this->data['refunded']) }}</p>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-6 col-xl-3">
            <div class="lr-stat">
                <span class="lr-stat__icon is-accent"><i class="bi bi-check2-circle"></i></span>
                <div>
                    <p class="lr-stat__label">{{ __('reports.daily.net') }}</p>
                    <p class="lr-stat__value">{{ Money::format($this->data['net']) }}</p>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-6 col-xl-3">
            <div class="lr-stat">
                <span class="lr-stat__icon is-info"><i class="bi bi-credit-card"></i></span>
                <div>
                    <p class="lr-stat__label">{{ __('reports.daily.payments') }}</p>
                    <p class="lr-stat__value">{{ $this->data['payments_count'] }}</p>
                    <p class="lr-stat__hint">{{ __('reports.daily.paid_orders') }}: {{ $this->data['paid_orders'] }}</p>
                </div>
            </div>
        </div>
    </section>

    <div class="row g-4">
        <div class="col-12 col-xl-5">
            <section class="lr-card h-100">
                <div class="lr-card__header"><h3>{{ __('reports.daily.by_method') }}</h3></div>
                <div class="lr-card__body">
                    @if ($this->data['by_method'] === [])
                        <p class="lr-text-muted mb-0">{{ __('reports.empty') }}</p>
                    @else
                        <div class="table-responsive lr-table-responsive">
                            <table class="table lr-table align-middle">
                                <thead>
                                    <tr>
                                        <th>{{ __('reports.fields.method') }}</th>
                                        <th>{{ __('reports.fields.count') }}</th>
                                        <th>{{ __('reports.fields.amount') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($this->data['by_method'] as $row)
                                        <tr>
                                            <td class="fw-semibold">{{ $row['label'] }}</td>
                                            <td>{{ $row['count'] }}</td>
                                            <td>{{ Money::format($row['total']) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </section>
        </div>

        <div class="col-12 col-xl-7">
            <section class="lr-card h-100">
                <div class="lr-card__header"><h3>{{ __('reports.daily.recent') }}</h3></div>
                <div class="lr-card__body">
                    @if ($this->data['recent'] === [])
                        <p class="lr-text-muted mb-0">{{ __('reports.empty') }}</p>
                    @else
                        <div class="table-responsive lr-table-responsive">
                            <table class="table lr-table align-middle">
                                <thead>
                                    <tr>
                                        <th>{{ __('reports.fields.date') }}</th>
                                        <th>{{ __('reports.fields.method') }}</th>
                                        <th>{{ __('reports.fields.user') }}</th>
                                        <th>{{ __('reports.fields.amount') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($this->data['recent'] as $payment)
                                        <tr>
                                            <td class="lr-text-small">{{ $payment->confirmed_at?->translatedFormat('d/m H:i') }}</td>
                                            <td>{{ $payment->method->translate('name', app()->getLocale()) }}</td>
                                            <td class="lr-text-small">{{ $payment->creator->name }}</td>
                                            <td class="fw-semibold">{{ $payment->currency->format($payment->amount, app()->getLocale()) }}</td>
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
</div>
