<?php

use App\Enums\OrderStatus;
use Brick\Math\BigDecimal;
use function Livewire\Volt\{computed, layout, state};

layout('layouts.admin');

state([
    'search' => '',
    'statusFilter' => 'all',
]);

$orders = computed(function () {
    return \App\Models\Order::query()
        ->with(['session.table', 'items.modifiers', 'payments.method', 'payments.refunds', 'creator'])
        ->whereIn('status', [
            OrderStatus::Open->value,
            OrderStatus::Paid->value,
            OrderStatus::Closed->value,
        ])
        ->when($this->search !== '', function ($query) {
            $query->whereHas('session.table', fn ($sub) => $sub->where('name', 'like', '%'.$this->search.'%'));
        })
        ->latest()
        ->get();
});

$rows = computed(function () {
    $locale = app()->getLocale();

    return $this->orders->map(function ($order) use ($locale): array {
        $settled = BigDecimal::of($order->balance())->compareTo(BigDecimal::zero()) <= 0;

        return [
            'order' => $order,
            'settled' => $settled,
            'total' => $order->formattedTotal($locale),
            'paid' => $order->formattedPaid($locale),
            'balance' => $order->formattedBalance($locale),
        ];
    });
});

$summary = computed(fn (): array => [
    'all' => $this->rows->count(),
    'pending' => $this->rows->where('settled', false)->count(),
    'settled' => $this->rows->where('settled', true)->count(),
]);

$filteredRows = computed(function () {
    return match ($this->statusFilter) {
        'pending' => $this->rows->where('settled', false),
        'settled' => $this->rows->where('settled', true),
        default => $this->rows,
    };
});

$clearFilters = function (): void {
    $this->reset(['search', 'statusFilter']);
};

?>

<div>
    <div class="lr-page-header">
        <div>
            <span class="lr-eyebrow">{{ __('navigation.cash') }}</span>
            <h2>{{ __('cash.orders.title') }}</h2>
            <p>{{ __('cash.orders.subtitle') }}</p>
        </div>
        <a href="{{ route('cash.index') }}" class="btn btn-soft btn-lg">
            <i class="bi bi-cash-coin"></i> {{ __('cash.dashboard.title') }}
        </a>
    </div>

    <div class="lr-cash-stats lr-cash-stats--orders">
        <div class="lr-cash-stat">
            <span><i class="bi bi-receipt"></i></span>
            <div>
                <small>{{ __('cash.orders.summary_all') }}</small>
                <strong>{{ $this->summary['all'] }}</strong>
            </div>
        </div>
        <div class="lr-cash-stat">
            <span class="is-accent"><i class="bi bi-hourglass-split"></i></span>
            <div>
                <small>{{ __('cash.orders.summary_pending') }}</small>
                <strong>{{ $this->summary['pending'] }}</strong>
            </div>
        </div>
        <div class="lr-cash-stat">
            <span class="is-success"><i class="bi bi-check2-circle"></i></span>
            <div>
                <small>{{ __('cash.orders.summary_settled') }}</small>
                <strong>{{ $this->summary['settled'] }}</strong>
            </div>
        </div>
    </div>

    <section class="lr-card">
        <div class="lr-card__body">
            <div class="lr-orders-toolbar">
                <div class="lr-orders-toolbar__search">
                    <label class="form-label" for="cash-order-search">{{ __('common.search') }}</label>
                    <div class="lr-orders-search">
                        <i class="bi bi-search"></i>
                        <input id="cash-order-search" type="search" wire:model.live.debounce.300ms="search"
                            placeholder="{{ __('cash.orders.search_placeholder') }}" class="form-control">
                    </div>
                </div>
                <div class="lr-orders-filters" role="group" aria-label="{{ __('cash.orders.filters') }}">
                    <button type="button"
                        class="lr-orders-filter {{ $statusFilter === 'all' ? 'is-active' : '' }}"
                        wire:click="$set('statusFilter', 'all')"
                        aria-pressed="{{ $statusFilter === 'all' ? 'true' : 'false' }}">
                        {{ __('cash.orders.all') }}
                        <span>{{ $this->summary['all'] }}</span>
                    </button>
                    <button type="button"
                        class="lr-orders-filter {{ $statusFilter === 'pending' ? 'is-active' : '' }}"
                        wire:click="$set('statusFilter', 'pending')"
                        aria-pressed="{{ $statusFilter === 'pending' ? 'true' : 'false' }}">
                        {{ __('cash.orders.summary_pending') }}
                        <span>{{ $this->summary['pending'] }}</span>
                    </button>
                    <button type="button"
                        class="lr-orders-filter {{ $statusFilter === 'settled' ? 'is-active' : '' }}"
                        wire:click="$set('statusFilter', 'settled')"
                        aria-pressed="{{ $statusFilter === 'settled' ? 'true' : 'false' }}">
                        {{ __('cash.orders.summary_settled') }}
                        <span>{{ $this->summary['settled'] }}</span>
                    </button>
                </div>
            </div>

            @if ($search !== '' || $statusFilter !== 'all')
                <div class="lr-orders-toolbar__meta">
                    <span>
                        <i class="bi bi-funnel"></i>
                        {{ __('cash.orders.showing', ['count' => $this->filteredRows->count()]) }}
                    </span>
                    <button type="button" class="btn btn-soft" wire:click="clearFilters">
                        <i class="bi bi-x-lg"></i> {{ __('common.reset') }}
                    </button>
                </div>
            @endif

            @if ($this->filteredRows->isEmpty())
                @php $hasFilters = $search !== '' || $statusFilter !== 'all'; @endphp
                <div class="lr-empty">
                    <span class="lr-empty__icon"><i class="bi bi-receipt"></i></span>
                    <h3>{{ $hasFilters ? __('cash.orders.no_matches') : __('cash.orders.empty') }}</h3>
                    <p>{{ $hasFilters ? __('cash.orders.no_matches_hint') : __('cash.orders.empty_hint') }}</p>
                    @if ($hasFilters)
                        <button type="button" class="btn btn-soft mt-3" wire:click="clearFilters">
                            {{ __('common.reset') }}
                        </button>
                    @endif
                </div>
            @else
                <div class="lr-cash-orders">
                    @foreach ($this->filteredRows as $row)
                        @php
                            $order = $row['order'];
                            $settled = $row['settled'];
                        @endphp
                        <article class="lr-cash-order {{ $settled ? 'is-settled' : 'is-pending' }}"
                            wire:key="cash-order-{{ $order->id }}">
                            <header class="lr-cash-order__head">
                                <div class="lr-cash-order__table">
                                    <span class="lr-cash-order__icon">
                                        <i class="bi {{ $settled ? 'bi-check2-circle' : 'bi-grid-3x3-gap' }}"></i>
                                    </span>
                                    <div>
                                        <h3>{{ $order->session?->table?->name ?? '—' }}</h3>
                                        <p>
                                            {{ __('cash.orders.order') }} #{{ $order->id }}
                                            <span aria-hidden="true">·</span>
                                            {{ $order->session?->guest_count ?? 0 }} {{ __('cash.orders.guests') }}
                                            @if ($order->session?->opened_at)
                                                <span aria-hidden="true">·</span>
                                                {{ __('cash.orders.opened_at') }}
                                                {{ $order->session->opened_at->translatedFormat('d/m H:i') }}
                                            @endif
                                        </p>
                                    </div>
                                </div>
                                <span class="lr-badge {{ $settled ? 'lr-badge--active' : 'lr-badge--inactive' }}">
                                    {{ $settled ? __('cash.orders.settled') : __('cash.orders.pending') }}
                                </span>
                            </header>

                            <dl class="lr-cash-order__amounts">
                                <div>
                                    <dt>{{ __('cash.orders.total') }}</dt>
                                    <dd>{{ $row['total'] }}</dd>
                                </div>
                                <div>
                                    <dt>{{ __('cash.orders.paid') }}</dt>
                                    <dd>{{ $row['paid'] }}</dd>
                                </div>
                                <div class="is-balance">
                                    <dt>{{ __('cash.orders.balance') }}</dt>
                                    <dd>{{ $row['balance'] }}</dd>
                                </div>
                            </dl>

                            <footer class="lr-cash-order__actions">
                                @if ($settled)
                                    @if ($order->payments->count() === 1)
                                        <a href="{{ route('cash.payment.receipt', $order->payments->first()) }}"
                                            class="btn btn-soft" target="_blank" rel="noopener noreferrer">
                                            <i class="bi bi-receipt"></i> {{ __('cash.orders.payment_receipt') }}
                                        </a>
                                    @elseif ($order->payments->count() > 1)
                                        <div class="dropdown">
                                            <button class="btn btn-soft dropdown-toggle" type="button"
                                                data-bs-toggle="dropdown" aria-expanded="false">
                                                <i class="bi bi-receipt"></i> {{ __('cash.orders.receipts') }}
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end">
                                                @foreach ($order->payments as $payment)
                                                    <li>
                                                        <a class="dropdown-item" target="_blank" rel="noopener noreferrer"
                                                            href="{{ route('cash.payment.receipt', $payment) }}">
                                                            #{{ $payment->id }} ·
                                                            {{ $payment->currency->format($payment->amount, app()->getLocale()) }}
                                                        </a>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @endif

                                    <a href="{{ route('cash.order.ticket', $order) }}" class="btn btn-primary"
                                        target="_blank" rel="noopener noreferrer">
                                        <i class="bi bi-printer"></i> {{ __('cash.orders.purchase_ticket') }}
                                    </a>
                                @else
                                    <a href="{{ route('cash.checkout', $order) }}" class="btn btn-primary">
                                        <i class="bi bi-cash-coin"></i> {{ __('cash.orders.checkout') }}
                                        <i class="bi bi-chevron-right"></i>
                                    </a>
                                @endif
                            </footer>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
</div>
