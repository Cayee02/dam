<?php

use App\Models\CashSession;
use App\Services\ReportService;
use App\Support\Money;
use function Livewire\Volt\{computed, layout, state};

layout('layouts.admin');

state(['session_id' => '']);

$data = computed(fn () => app(ReportService::class)->cashSummary($this->session_id ? (int) $this->session_id : null));

$sessions = computed(fn () => CashSession::query()->latest('opened_at')->get());

?>

<div>
    <div class="lr-page-header">
        <div>
            <span class="lr-eyebrow">{{ __('navigation.reports') }}</span>
            <h2>{{ __('reports.cash.title') }}</h2>
            <p>{{ __('reports.cash.subtitle') }}</p>
        </div>
        <button type="button" class="btn btn-soft btn-lg" onclick="window.print()">
            <i class="bi bi-printer"></i> {{ __('reports.actions.print') }}
        </button>
    </div>

    <section class="lr-card mb-4">
        <div class="lr-card__body">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-6">
                    <label class="form-label" for="cash-session">{{ __('reports.cash.session') }}</label>
                    <select id="cash-session" wire:model.live="session_id" class="form-select">
                        <option value="">{{ __('reports.filters.all') }}</option>
                        @foreach ($this->sessions as $session)
                            <option value="{{ $session->id }}">
                                #{{ $session->id }} · {{ $session->opened_at->translatedFormat('d/m H:i') }} · {{ $session->opener->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    </section>

    @if (! $this->data['session'])
        <div class="lr-empty">
            <span class="lr-empty__icon"><i class="bi bi-cash-coin"></i></span>
            <p>{{ __('reports.cash.no_session') }}</p>
        </div>
    @else
        @php $summary = $this->data; @endphp
        <section class="row g-3 mb-4">
            <div class="col-12 col-md-4">
                <div class="lr-stat">
                    <span class="lr-stat__icon"><i class="bi bi-cash-stack"></i></span>
                    <div>
                        <p class="lr-stat__label">{{ __('reports.daily.gross') }}</p>
                        <p class="lr-stat__value">{{ Money::format($summary['gross']) }}</p>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="lr-stat">
                    <span class="lr-stat__icon is-secondary"><i class="bi bi-arrow-repeat"></i></span>
                    <div>
                        <p class="lr-stat__label">{{ __('reports.daily.refunds') }}</p>
                        <p class="lr-stat__value">{{ Money::format($summary['refunded']) }}</p>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="lr-stat">
                    <span class="lr-stat__icon is-accent"><i class="bi bi-check2-circle"></i></span>
                    <div>
                        <p class="lr-stat__label">{{ __('reports.cash.net') }}</p>
                        <p class="lr-stat__value">{{ Money::format($summary['net']) }}</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="lr-card">
            <div class="lr-card__header">
                <div>
                    <h3>{{ __('reports.cash.session') }} #{{ $summary['session']->id }}</h3>
                    <p>
                        {{ $summary['session']->opened_at->translatedFormat('d/m H:i') }}
                        @if ($summary['session']->closed_at)
                            · {{ $summary['session']->closed_at->translatedFormat('d/m H:i') }}
                        @endif
                    </p>
                </div>
            </div>
            <div class="lr-card__body">
                <div class="table-responsive lr-table-responsive">
                    <table class="table lr-table align-middle">
                        <thead>
                            <tr>
                                <th>{{ __('common.currency') }}</th>
                                <th>{{ __('reports.cash.opening') }}</th>
                                <th>{{ __('reports.cash.counted') }}</th>
                                <th>{{ __('reports.cash.difference') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($summary['currencies'] as $row)
                                <tr>
                                    <td class="fw-bold">{{ $row->currency->value }}</td>
                                    <td>{{ $row->currency->format($row->opening_amount, app()->getLocale()) }}</td>
                                    <td>{{ $row->counted_amount ? $row->currency->format($row->counted_amount, app()->getLocale()) : '—' }}</td>
                                    <td>{{ $row->difference ? $row->currency->format($row->difference, app()->getLocale()) : '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    @endif
</div>
