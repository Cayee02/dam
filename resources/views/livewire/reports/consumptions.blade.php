<?php

use App\Services\ReportService;
use App\Support\Money;
use App\Support\Quantity;
use function Livewire\Volt\{computed, layout, state};

layout('layouts.admin');

state([
    'date' => function () {
        $requested = request()->query('date');

        return is_string($requested) && $requested !== ''
            ? $requested
            : now()->toDateString();
    },
    'detailOrderId' => null,
]);

$data = computed(function () {
    try {
        $date = $this->date
            ? \Carbon\Carbon::createFromFormat('Y-m-d', $this->date)->startOfDay()
            : now()->startOfDay();
    } catch (\Throwable) {
        $date = now()->startOfDay();
    }

    return app(ReportService::class)->consumptions($date);
});

$detail = computed(function () {
    if (! $this->detailOrderId) {
        return null;
    }

    foreach ($this->data['consumptions'] as $row) {
        if ($row['order']->id === (int) $this->detailOrderId) {
            return $row;
        }
    }

    return null;
});

$clearFilters = function (): void {
    $this->date = now()->toDateString();
    $this->detailOrderId = null;
};

$openDetail = function (int $orderId): void {
    $this->detailOrderId = $orderId;
};

$closeDetail = function (): void {
    $this->detailOrderId = null;
};

?>

<div wire:keydown.escape.window="closeDetail">
    <div class="lr-page-header">
        <div>
            <span class="lr-eyebrow">{{ __('navigation.reports') }}</span>
            <h2>{{ __('reports.consumptions.title') }}</h2>
            <p>{{ __('reports.consumptions.subtitle') }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-soft btn-lg"
                href="{{ route('reports.consumptions.export.xlsx', ['date' => $this->data['date']->toDateString()]) }}">
                <i class="bi bi-file-earmark-excel"></i> XLSX
            </a>
            <a class="btn btn-soft btn-lg"
                href="{{ route('reports.consumptions.export.pdf', ['date' => $this->data['date']->toDateString()]) }}">
                <i class="bi bi-file-earmark-pdf"></i> PDF
            </a>
            <a class="btn btn-soft btn-lg"
                href="{{ route('reports.consumptions.print.a4', ['date' => $this->data['date']->toDateString()]) }}"
                target="_blank" rel="noopener">
                <i class="bi bi-printer"></i> {{ __('reports.consumptions.print_a4') }}
            </a>
            <a class="btn btn-soft btn-lg"
                href="{{ route('reports.consumptions.print.thermal', ['date' => $this->data['date']->toDateString()]) }}"
                target="_blank" rel="noopener">
                <i class="bi bi-receipt"></i> {{ __('reports.consumptions.print_thermal') }}
            </a>
        </div>
    </div>

    <section class="lr-card mb-4">
        <div class="lr-card__body">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-4">
                    <label class="form-label" for="consumption-date">{{ __('reports.fields.date') }}</label>
                    <input id="consumption-date" type="date" wire:model.live="date" class="form-control">
                </div>
                <div class="col-12 col-md-3">
                    <button type="button" class="btn btn-soft w-100" wire:click="clearFilters">
                        <i class="bi bi-arrow-counterclockwise"></i> {{ __('reports.filters.clear') }}
                    </button>
                </div>
                <div class="col-12 col-md-5">
                    <p class="lr-text-muted mb-0">{{ __('reports.consumptions.filter_hint') }}</p>
                </div>
            </div>
        </div>
    </section>

    <section class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="lr-stat">
                <span class="lr-stat__icon"><i class="bi bi-receipt"></i></span>
                <div>
                    <p class="lr-stat__label">{{ __('reports.consumptions.consumptions_count') }}</p>
                    <p class="lr-stat__value">{{ $this->data['consumptions_count'] }}</p>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="lr-stat">
                <span class="lr-stat__icon is-secondary"><i class="bi bi-basket"></i></span>
                <div>
                    <p class="lr-stat__label">{{ __('reports.consumptions.items_count') }}</p>
                    <p class="lr-stat__value">{{ Quantity::format($this->data['items_count']) }}</p>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="lr-stat">
                <span class="lr-stat__icon is-accent"><i class="bi bi-cash-stack"></i></span>
                <div>
                    <p class="lr-stat__label">{{ __('reports.consumptions.day_total') }}</p>
                    @forelse ($this->data['totals'] as $totalRow)
                        <p class="lr-stat__value">{{ $totalRow['currency']->format($totalRow['total']) }}</p>
                    @empty
                        <p class="lr-stat__value">{{ Money::format('0') }}</p>
                    @endforelse
                </div>
            </div>
        </div>
    </section>

    <section class="lr-card">
        <div class="lr-card__header">
            <div>
                <h3>{{ __('reports.consumptions.list') }}</h3>
                <p>{{ __('reports.consumptions.list_hint') }}</p>
            </div>
            <span class="lr-badge lr-badge--active">
                {{ $this->data['date']->translatedFormat('d M Y') }}
            </span>
        </div>
        <div class="lr-card__body p-0">
            @if ($this->data['consumptions'] === [])
                <div class="p-4">
                    <p class="lr-text-muted mb-0">{{ __('reports.consumptions.empty') }}</p>
                </div>
            @else
                <div class="table-responsive lr-table-responsive">
                    <table class="table lr-table lr-consumptions-table align-middle">
                        <thead>
                            <tr>
                                <th>{{ __('reports.consumptions.table_client_header') }}</th>
                                <th>{{ __('reports.consumptions.time') }}</th>
                                <th>{{ __('reports.consumptions.products') }}</th>
                                <th class="text-end">{{ __('reports.consumptions.total') }}</th>
                                <th>{{ __('reports.consumptions.status') }}</th>
                                <th class="text-end">{{ __('reports.consumptions.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->data['consumptions'] as $row)
                                <tr wire:key="consumption-{{ $row['order']->id }}">
                                    <td>
                                        <strong>{{ $row['label'] }}</strong>
                                        @if ($row['area'])
                                            <div class="lr-text-muted lr-text-small">{{ $row['area'] }}</div>
                                        @endif
                                    </td>
                                    <td class="lr-text-small">{{ $row['created_at']->format('H:i') }}</td>
                                    <td>
                                        <ul class="lr-consumption-items">
                                            @foreach ($row['items'] as $item)
                                                <li>
                                                    <span>
                                                        <strong>{{ Quantity::format($item->quantity) }} ×</strong>
                                                        {{ $item->product_name }}
                                                    </span>
                                                    <span>{{ $item->currency->format($item->lineTotal()) }}</span>
                                                </li>
                                                @if ($item->modifiers->isNotEmpty())
                                                    <li class="lr-consumption-items__meta">
                                                        <span>+ {{ $item->modifiers->pluck('modifier_name')->implode(', ') }}</span>
                                                    </li>
                                                @endif
                                                @if ($item->observation)
                                                    <li class="lr-consumption-items__meta">
                                                        <span>※ {{ $item->observation }}</span>
                                                    </li>
                                                @endif
                                            @endforeach
                                        </ul>
                                    </td>
                                    <td class="text-end">
                                        <strong>{{ $row['order']->currency->format($row['total']) }}</strong>
                                        @if ($row['has_balance'])
                                            <div class="lr-text-muted lr-text-small">
                                                {{ __('reports.consumptions.balance') }}:
                                                {{ $row['order']->currency->format($row['balance']) }}
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="d-grid gap-1">
                                            <span class="lr-badge {{ $row['order']->status->badgeClass() }}">
                                                {{ $row['order']->status->label() }}
                                            </span>
                                            <span class="lr-badge {{ match ($row['payment_state']) {
                                                'paid' => 'lr-badge--active',
                                                'partial' => 'lr-badge--manager',
                                                default => 'lr-badge--cashier',
                                            } }}">
                                                {{ __('reports.consumptions.payment_states.'.$row['payment_state']) }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-soft"
                                            wire:click="openDetail({{ $row['order']->id }})">
                                            <i class="bi bi-eye"></i> {{ __('reports.consumptions.details') }}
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

    @if ($this->detail)
        @php
            $detail = $this->detail;
            $detailOrder = $detail['order'];
        @endphp
        <div class="lr-modal-backdrop" wire:click="closeDetail">
            <div class="lr-modal lr-modal--detail" role="dialog" aria-modal="true"
                aria-label="{{ __('reports.consumptions.detail_title') }}" wire:click.stop>
                <header class="lr-detail__header">
                    <div>
                        <span class="lr-eyebrow">{{ __('reports.consumptions.detail_title') }}</span>
                        <h3>{{ $detail['label'] }}</h3>
                        <p class="lr-text-muted mb-0">
                            {{ __('reports.consumptions.order') }} #{{ $detailOrder->id }}
                            · {{ $detailOrder->created_at?->translatedFormat('d/m/Y H:i') }}
                        </p>
                    </div>
                    <button type="button" class="btn btn-soft" wire:click="closeDetail"
                        aria-label="{{ __('reports.consumptions.close') }}">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </header>

                <div class="lr-detail__body">
                    <section class="lr-detail__grid">
                        <div>
                            <span>{{ __('reports.consumptions.table') }}</span>
                            <strong>{{ $detail['table'] }}</strong>
                        </div>
                        <div>
                            <span>{{ __('reports.consumptions.client') }}</span>
                            <strong>{{ __('reports.consumptions.client_number', ['number' => $detail['client_number']]) }}</strong>
                        </div>
                        <div>
                            <span>{{ __('reports.consumptions.waiter') }}</span>
                            <strong>{{ $detail['waiter'] ?? '—' }}</strong>
                        </div>
                        <div>
                            <span>{{ __('reports.consumptions.guests') }}</span>
                            <strong>{{ $detail['guest_count'] ?? '—' }}</strong>
                        </div>
                        <div>
                            <span>{{ __('reports.consumptions.status') }}</span>
                            <strong>{{ $detailOrder->status->label() }}</strong>
                        </div>
                        <div>
                            <span>{{ __('reports.consumptions.payment_state') }}</span>
                            <strong>{{ __('reports.consumptions.payment_states.'.$detail['payment_state']) }}</strong>
                        </div>
                        <div>
                            <span>{{ __('reports.consumptions.source') }}</span>
                            <strong>{{ $detailOrder->source?->label() ?? '—' }}</strong>
                        </div>
                        <div>
                            <span>{{ __('reports.consumptions.opened_at') }}</span>
                            <strong>{{ $detail['opened_at']?->translatedFormat('d/m/Y H:i') ?? '—' }}</strong>
                        </div>
                        <div>
                            <span>{{ __('reports.consumptions.closed_at') }}</span>
                            <strong>{{ $detailOrder->session?->closed_at?->translatedFormat('d/m/Y H:i') ?? '—' }}</strong>
                        </div>
                    </section>

                    <section class="lr-detail__section">
                        <div class="lr-detail__section-head">
                            <h4>{{ __('reports.consumptions.items') }}</h4>
                            <span class="lr-badge lr-badge--waiter">{{ $detailOrder->items->count() }}</span>
                        </div>
                        <div class="table-responsive">
                            <table class="table lr-table align-middle">
                                <thead>
                                    <tr>
                                        <th>{{ __('reports.consumptions.product') }}</th>
                                        <th class="text-end">{{ __('reports.consumptions.quantity') }}</th>
                                        <th class="text-end">{{ __('reports.consumptions.unit_price') }}</th>
                                        <th class="text-end">{{ __('reports.consumptions.line_total') }}</th>
                                        <th>{{ __('reports.consumptions.item_status') }}</th>
                                        <th>{{ __('reports.consumptions.added_by') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($detailOrder->items as $item)
                                        <tr wire:key="detail-item-{{ $item->id }}">
                                            <td>
                                                <div class="{{ $item->status->isCancelled() ? 'text-decoration-line-through lr-text-muted' : '' }}">
                                                    <strong>{{ $item->product_name }}</strong>
                                                    @if ($item->menu_code)
                                                        <span class="lr-text-muted">[{{ $item->menu_code }}]</span>
                                                    @endif
                                                </div>
                                                @foreach ($item->modifiers as $modifier)
                                                    <div class="lr-text-muted lr-text-small">
                                                        + {{ $modifier->modifier_name }}
                                                        ({{ $item->currency->format($modifier->price_adjustment) }})
                                                    </div>
                                                @endforeach
                                                @if ($item->observation)
                                                    <div class="lr-text-muted lr-text-small">※ {{ $item->observation }}</div>
                                                @endif
                                            </td>
                                            <td class="text-end">{{ Quantity::format($item->quantity) }}</td>
                                            <td class="text-end">{{ $item->currency->format($item->unit_price) }}</td>
                                            <td class="text-end fw-semibold">{{ $item->currency->format($item->lineTotal()) }}</td>
                                            <td>
                                                <span class="lr-badge {{ $item->status->badgeClass() }}">
                                                    {{ $item->status->label() }}
                                                </span>
                                            </td>
                                            <td class="lr-text-small">
                                                {{ $item->addedBy?->name ?? '—' }}
                                                @if ($item->added_at)
                                                    <div class="lr-text-muted">{{ $item->added_at->translatedFormat('d/m H:i') }}</div>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <div class="lr-detail__columns">
                        <section class="lr-detail__section">
                            <div class="lr-detail__section-head">
                                <h4>{{ __('reports.consumptions.payments') }}</h4>
                            </div>
                            @if ($detailOrder->payments->isEmpty())
                                <p class="lr-text-muted mb-0">{{ __('reports.consumptions.no_payments') }}</p>
                            @else
                                <div class="table-responsive">
                                    <table class="table lr-table align-middle">
                                        <thead>
                                            <tr>
                                                <th>{{ __('reports.consumptions.method') }}</th>
                                                <th class="text-end">{{ __('reports.consumptions.amount') }}</th>
                                                <th>{{ __('reports.consumptions.payment_status') }}</th>
                                                <th>{{ __('reports.consumptions.confirmed_at') }}</th>
                                                <th>{{ __('reports.consumptions.user') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($detailOrder->payments as $payment)
                                                <tr wire:key="detail-payment-{{ $payment->id }}">
                                                    <td>{{ $payment->method->translate('name', app()->getLocale()) }}</td>
                                                    <td class="text-end">
                                                        {{ $payment->currency->format($payment->amount) }}
                                                        @if ($payment->currency !== $detailOrder->currency)
                                                            <div class="lr-text-muted lr-text-small">
                                                                = {{ $detailOrder->currency->format($payment->amount_base) }}
                                                            </div>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <span class="lr-badge {{ $payment->status->badgeClass() }}">
                                                            {{ $payment->status->label() }}
                                                        </span>
                                                    </td>
                                                    <td class="lr-text-small">{{ $payment->confirmed_at?->translatedFormat('d/m H:i') ?? '—' }}</td>
                                                    <td class="lr-text-small">{{ $payment->creator?->name ?? '—' }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </section>

                        <section class="lr-detail__section">
                            <div class="lr-detail__section-head">
                                <h4>{{ __('reports.consumptions.totals') }}</h4>
                            </div>
                            <dl class="lr-detail__totals">
                                <div>
                                    <dt>{{ __('reports.consumptions.subtotal') }}</dt>
                                    <dd>{{ $detailOrder->currency->format($detail['subtotal']) }}</dd>
                                </div>
                                @if ($detail['has_service_charge'])
                                    <div>
                                        <dt>{{ $detailOrder->service_charge_label ?: __('reports.consumptions.service_charge') }}</dt>
                                        <dd>{{ $detailOrder->currency->format($detail['service_charge']) }}</dd>
                                    </div>
                                @endif
                                @if ($detail['has_discount'])
                                    <div>
                                        <dt>
                                            {{ __('reports.consumptions.discount') }}
                                            @if ($detailOrder->discount_reason)
                                                <span class="lr-text-muted lr-text-small">({{ $detailOrder->discount_reason }})</span>
                                            @endif
                                        </dt>
                                        <dd>− {{ $detailOrder->currency->format($detail['discount']) }}</dd>
                                    </div>
                                @endif
                                <div class="is-total">
                                    <dt>{{ __('reports.consumptions.total') }}</dt>
                                    <dd>{{ $detailOrder->currency->format($detail['total']) }}</dd>
                                </div>
                                <div>
                                    <dt>{{ __('reports.consumptions.paid') }}</dt>
                                    <dd>{{ $detailOrder->currency->format($detail['paid']) }}</dd>
                                </div>
                                <div class="{{ $detail['has_balance'] ? 'is-due' : '' }}">
                                    <dt>{{ __('reports.consumptions.balance') }}</dt>
                                    <dd>{{ $detailOrder->currency->format($detail['balance']) }}</dd>
                                </div>
                            </dl>
                        </section>
                    </div>
                </div>

                <footer class="lr-detail__footer">
                    <button type="button" class="btn btn-soft btn-lg" wire:click="closeDetail">
                        <i class="bi bi-x-lg"></i> {{ __('reports.consumptions.close') }}
                    </button>
                </footer>
            </div>
        </div>
    @endif
</div>
