<?php

use App\Models\CashSession;
use App\Services\ReportService;
use App\Support\Money;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use function Livewire\Volt\{computed, layout, state};

layout('layouts.admin');

state(['session_id' => '']);

$data = computed(fn () => app(ReportService::class)->cashSummary($this->session_id ? (int) $this->session_id : null));

$sessions = computed(fn () => CashSession::query()
    ->with(['opener', 'currencies', 'payments'])
    ->latest('opened_at')
    ->get());

$shiftRows = computed(function (): array {
    return $this->sessions->map(function ($shift): array {
        $collected = [];
        $net = BigDecimal::zero();

        foreach ($shift->payments as $payment) {
            $code = $payment->currency->value;
            $collected[$code] = ($collected[$code] ?? BigDecimal::zero())->plus($payment->amount);
            $net = $net->plus($payment->amount_base);
        }

        return [
            'session' => $shift,
            'collected' => array_map(fn ($amount) => $amount->toScale(4, RoundingMode::HalfUp)->__toString(), $collected),
            'net' => $net->toScale(4, RoundingMode::HalfUp)->__toString(),
        ];
    })->all();
});

$methodRows = computed(function (): array {
    $payments = $this->data['payments'] ?? collect();
    $rows = $payments->groupBy(fn ($payment) => $payment->payment_method_id)->map(function ($items) {
        $total = BigDecimal::zero();

        foreach ($items as $payment) {
            $total = $total->plus($payment->amount_base);
        }

        return [
            'label' => $items->first()->method->translate('name', app()->getLocale()),
            'count' => $items->count(),
            'total' => $total->toScale(4, RoundingMode::HalfUp)->__toString(),
        ];
    })->sortByDesc(fn (array $row) => (float) $row['total'])->values()->all();

    $max = BigDecimal::zero();
    foreach ($rows as $row) {
        $value = BigDecimal::of($row['total']);
        if ($value->compareTo($max) > 0) {
            $max = $value;
        }
    }

    return array_map(static fn (array $row): array => [
        ...$row,
        'label_money' => Money::format($row['total']),
        'percent' => $max->isZero()
            ? '0'
            : BigDecimal::of($row['total'])->multipliedBy('100')->dividedBy($max, 2, RoundingMode::HalfUp)->__toString(),
    ], $rows);
});

$recentPayments = computed(fn () => ($this->data['payments'] ?? collect())
    ->sortByDesc('confirmed_at')
    ->take(6)
    ->values());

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
        <div class="lr-card__header">
            <div>
                <h3><i class="bi bi-clock-history"></i> {{ __('reports.cash.shifts') }}</h3>
                <p>{{ __('reports.cash.subtitle') }}</p>
            </div>
            <span class="lr-badge">{{ $this->sessions->count() }}</span>
        </div>
        <div class="lr-card__body">
            @if ($this->shiftRows === [])
                <p class="lr-text-muted mb-0">{{ __('reports.cash.no_session') }}</p>
            @else
                <div class="table-responsive lr-table-responsive">
                    <table class="table lr-table align-middle lr-shift-report-table">
                        <thead>
                            <tr>
                                <th>{{ __('cash.dashboard.shift') }}</th>
                                <th>{{ __('cash.dashboard.opened_at') }}</th>
                                <th>{{ __('reports.cash.closed_at') }}</th>
                                <th>{{ __('reports.cash.payments_count') }}</th>
                                <th>{{ __('cash.dashboard.collected') }}</th>
                                <th>{{ __('reports.cash.net') }}</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->shiftRows as $row)
                                @php $shift = $row['session']; @endphp
                                <tr class="{{ (string) $session_id === (string) $shift->id ? 'is-selected' : '' }}">
                                    <td class="fw-bold">#{{ $shift->id }}</td>
                                    <td>{{ $shift->opened_at->translatedFormat('d/m H:i') }}</td>
                                    <td>{{ $shift->closed_at?->translatedFormat('d/m H:i') ?? '—' }}</td>
                                    <td>{{ $shift->payments->count() }}</td>
                                    <td>
                                        @foreach ($row['collected'] as $code => $amount)
                                            <span class="lr-shift-report-currency"><b>{{ $code }}</b> {{ \App\Enums\Currency::from($code)->format($amount, app()->getLocale()) }}</span>
                                        @endforeach
                                    </td>
                                    <td class="fw-bold">{{ Money::format($row['net']) }}</td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-soft btn-sm"
                                            wire:click="$set('session_id', {{ $shift->id }})">
                                            {{ (string) $session_id === (string) $shift->id ? __('reports.cash.selected') : __('reports.cash.view_shift') }}
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>

    <section class="lr-card lr-report-filters mb-4">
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
            <h3>{{ __('reports.cash.no_session') }}</h3>
            <p>{{ __('reports.cash.subtitle') }}</p>
        </div>
    @else
        @php $summary = $this->data; @endphp

        <section class="lr-cash-report-hero">
            <div>
                <span class="lr-cash-report-hero__id">{{ __('reports.cash.session') }} #{{ $summary['session']->id }}</span>
                <span class="lr-badge {{ $summary['session']->closed_at ? '' : 'lr-badge--active' }}">
                    {{ $summary['session']->closed_at ? __('cash.session_status.closed') : __('cash.session_status.open') }}
                </span>
            </div>
            <div class="lr-cash-report-hero__meta">
                <span><i class="bi bi-clock"></i> {{ $summary['session']->opened_at->translatedFormat('d M Y H:i') }}</span>
                @if ($summary['session']->closed_at)
                    <span><i class="bi bi-lock"></i> {{ __('reports.cash.closed_at') }}: {{ $summary['session']->closed_at->translatedFormat('d M Y H:i') }}</span>
                @endif
                <span><i class="bi bi-person"></i> {{ $summary['session']->opener->name }}</span>
            </div>
        </section>

        <section class="lr-report-kpis">
            <div class="lr-report-kpi">
                <span class="lr-report-kpi__icon"><i class="bi bi-cash-stack"></i></span>
                <div>
                    <small>{{ __('reports.daily.gross') }}</small>
                    <strong>{{ Money::format($summary['gross']) }}</strong>
                </div>
            </div>
            <div class="lr-report-kpi">
                <span class="lr-report-kpi__icon is-secondary"><i class="bi bi-arrow-repeat"></i></span>
                <div>
                    <small>{{ __('reports.daily.refunds') }}</small>
                    <strong>{{ Money::format($summary['refunded']) }}</strong>
                </div>
            </div>
            <div class="lr-report-kpi is-highlight">
                <span class="lr-report-kpi__icon is-accent"><i class="bi bi-check2-circle"></i></span>
                <div>
                    <small>{{ __('reports.cash.net') }}</small>
                    <strong>{{ Money::format($summary['net']) }}</strong>
                </div>
            </div>
            <div class="lr-report-kpi">
                <span class="lr-report-kpi__icon is-info"><i class="bi bi-receipt"></i></span>
                <div>
                    <small>{{ __('reports.cash.payments_count') }}</small>
                    <strong>{{ $summary['payments']->count() }}</strong>
                </div>
            </div>
        </section>

        <div class="lr-report-insights">
            <section class="lr-card">
                <div class="lr-card__header">
                    <h3><i class="bi bi-cash-coin"></i> {{ __('reports.cash.opening') }} / {{ __('reports.cash.counted') }}</h3>
                </div>
                <div class="lr-card__body">
                    <div class="lr-cash-audit">
                        @foreach ($summary['currencies'] as $row)
                            @php
                                $hasDifference = \Brick\Math\BigDecimal::of((string) ($row->difference ?? '0'))->compareTo(\Brick\Math\BigDecimal::zero()) !== 0;
                            @endphp
                            <article class="lr-cash-audit__item {{ $hasDifference ? 'has-difference' : '' }}">
                                <div class="lr-cash-audit__head">
                                    <span class="lr-cash-audit__code">{{ $row->currency->value }}</span>
                                    <strong>{{ $row->currency->label() }} ({{ $row->currency->symbol() }})</strong>
                                    <span class="lr-badge {{ $hasDifference ? 'lr-badge--danger' : '' }}">
                                        {{ $hasDifference ? __('reports.cash.difference_alert') : __('reports.cash.balanced') }}
                                    </span>
                                </div>
                                <dl>
                                    <div>
                                        <dt>{{ __('reports.cash.opening') }}</dt>
                                        <dd>{{ $row->currency->format($row->opening_amount, app()->getLocale()) }}</dd>
                                    </div>
                                    <div>
                                        <dt>{{ __('reports.cash.counted') }}</dt>
                                        <dd>{{ $row->counted_amount ? $row->currency->format($row->counted_amount, app()->getLocale()) : '—' }}</dd>
                                    </div>
                                    <div>
                                        <dt>{{ __('reports.cash.difference') }}</dt>
                                        <dd>{{ $row->difference ? $row->currency->format($row->difference, app()->getLocale()) : '—' }}</dd>
                                    </div>
                                </dl>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>

            <div class="lr-report-side">
                <section class="lr-card">
                    <div class="lr-card__header">
                        <h3><i class="bi bi-credit-card"></i> {{ __('reports.cash.by_method') }}</h3>
                    </div>
                    <div class="lr-card__body">
                        @if ($this->methodRows === [])
                            <p class="lr-text-muted mb-0">{{ __('reports.cash.no_payments') }}</p>
                        @else
                            <div class="lr-report-methods">
                                @foreach ($this->methodRows as $row)
                                    <div class="lr-report-method">
                                        <div class="lr-report-method__top">
                                            <span>{{ $row['label'] }}</span>
                                            <b>{{ $row['label_money'] }}</b>
                                        </div>
                                        <div class="lr-report-bar__track"><i style="width: {{ $row['percent'] }}%"></i></div>
                                        <small>{{ $row['count'] }} · {{ $row['percent'] }}%</small>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </section>

                <section class="lr-card">
                    <div class="lr-card__header">
                        <h3><i class="bi bi-clock-history"></i> {{ __('reports.cash.recent_payments') }}</h3>
                    </div>
                    <div class="lr-card__body">
                        @if ($this->recentPayments->isEmpty())
                            <p class="lr-text-muted mb-0">{{ __('reports.cash.no_payments') }}</p>
                        @else
                            <div class="lr-cash-recent">
                                @foreach ($this->recentPayments as $payment)
                                    <div class="lr-cash-recent__row">
                                        <span class="lr-cash-recent__time">{{ $payment->confirmed_at?->translatedFormat('H:i') ?? '—' }}</span>
                                        <div>
                                            <strong>{{ $payment->method->translate('name', app()->getLocale()) }}</strong>
                                            <small>{{ $payment->currency->value }}</small>
                                        </div>
                                        <b>{{ $payment->currency->format($payment->amount, app()->getLocale()) }}</b>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </section>
            </div>
        </div>
    @endif
</div>
