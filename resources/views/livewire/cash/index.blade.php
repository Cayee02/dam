<?php

use App\Enums\Currency;
use App\Models\CashSession;
use App\Services\AuditLogger;
use App\Services\CashSessionService;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\Redirect;
use function Livewire\Volt\{computed, layout, state};

layout('layouts.admin');

state([
    'opening' => ['PYG' => '', 'USD' => '', 'BRL' => ''],
    'counted' => ['PYG' => '', 'USD' => '', 'BRL' => ''],
    'notes' => '',
    'status' => '',
    'statusType' => 'success',
]);

$session = computed(fn () => app(CashSessionService::class)->current()?->load('opener', 'currencies', 'payments.method'));

$pendingOrders = computed(fn () => \App\Models\Order::query()
    ->with(['session.table', 'items.modifiers', 'payments.refunds'])
    ->where('status', \App\Enums\OrderStatus::Open->value)
    ->get()
    ->filter(fn ($order) => \Brick\Math\BigDecimal::of($order->balance())->compareTo(\Brick\Math\BigDecimal::zero()) > 0));

$history = computed(function (): array {
    return CashSession::query()
        ->with(['currencies', 'payments'])
        ->latest('opened_at')
        ->limit(10)
        ->get()
        ->map(function (CashSession $shift): array {
            $collected = [];

            foreach ($shift->payments as $payment) {
                $code = $payment->currency->value;
                $collected[$code] = ($collected[$code] ?? BigDecimal::zero())->plus($payment->amount);
            }

            return [
                'session' => $shift,
                'collected' => array_map(fn ($amount) => $amount->toScale(4, RoundingMode::HalfUp)->__toString(), $collected),
                'payments_count' => $shift->payments->count(),
            ];
        })->all();
});

$currencySummary = computed(function (): array {
    $session = $this->session;

    if (! $session) {
        return [];
    }

    return $session->currencies->map(function ($row) use ($session): array {
        $paid = BigDecimal::zero();

        foreach ($session->payments as $payment) {
            if ($payment->currency === $row->currency) {
                $paid = $paid->plus($payment->amount);
            }
        }

        return [
            'currency' => $row->currency,
            'opening' => $row->opening_amount,
            'paid' => $paid->__toString(),
            'expected' => BigDecimal::of($row->opening_amount)
                ->plus($paid)
                ->toScale(4, RoundingMode::HalfUp)
                ->__toString(),
        ];
    })->all();
});

$openSession = function (CashSessionService $service): void {
    try {
        $service->open(auth()->user(), $this->opening);
        $this->statusType = 'success';
        $this->status = __('cash.dashboard.session_opened');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
        $this->reset(['notes']);
    } catch (\RuntimeException $exception) {
        $this->statusType = 'danger';
        $this->status = $exception->getMessage();
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    }
};

$closeSession = function (CashSessionService $service) {
    if (! $this->session) {
        return;
    }

    try {
        $service->close($this->session, auth()->user(), $this->counted);
        session()->flash('status', __('cash.dashboard.session_closed'));

        return Redirect::route('cash.index');
    } catch (\RuntimeException $exception) {
        $this->statusType = 'danger';
        $this->status = $exception->getMessage();
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    }
};

?>

<div>
    <div class="lr-page-header">
        <div>
            <span class="lr-eyebrow">{{ __('navigation.cash') }}</span>
            <h2>{{ __('cash.dashboard.title') }}</h2>
            <p>{{ __('cash.dashboard.subtitle') }}</p>
        </div>
        <a href="{{ route('cash.orders') }}" class="btn btn-primary btn-lg">
            <i class="bi bi-receipt"></i> {{ __('cash.orders.title') }}
        </a>
    </div>


    @if (! $this->session)
        <section class="lr-card">
            <div class="lr-card__header">
                <div>
                    <h3>{{ __('cash.dashboard.open_session') }}</h3>
                    <p>{{ __('cash.dashboard.no_session') }}</p>
                </div>
                <span class="lr-badge">
                    <i class="bi bi-cash-stack"></i> {{ __('cash.dashboard.opening') }}
                </span>
            </div>
            <div class="lr-card__body">
                <form wire:submit="openSession">
                    <p class="lr-cash-money-grid__hint" id="opening-hint">
                        <i class="bi bi-info-circle"></i> {{ __('cash.dashboard.opening_hint') }}
                    </p>
                    <div class="lr-form-grid lr-cash-money-grid">
                        @foreach (Currency::cases() as $currency)
                            <div class="lr-cash-money">
                                <div class="lr-cash-money__head">
                                    <span class="lr-cash-money__code">{{ $currency->value }}</span>
                                    <label class="lr-cash-money__name" for="opening-{{ $currency->value }}">
                                        {{ $currency->label() }}
                                    </label>
                                </div>
                                <div class="lr-cash-money-input">
                                    <input id="opening-{{ $currency->value }}" type="text" inputmode="decimal"
                                        wire:model="opening.{{ $currency->value }}" class="form-control" placeholder="0"
                                        aria-describedby="opening-hint">
                                    <span>{{ $currency->symbol() }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="lr-cash-money-actions">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="bi bi-unlock"></i> {{ __('cash.dashboard.open_session') }}
                        </button>
                    </div>
                </form>
            </div>
        </section>
    @else
        @php $activeSession = $this->session; @endphp

        <section class="lr-card mb-4">
            <div class="lr-card__header">
                <div>
                    <h3>{{ __('cash.dashboard.current_session') }}</h3>
                    <p>
                        {{ __('cash.dashboard.opened_at') }}: {{ $activeSession->opened_at->translatedFormat('d M Y H:i') }}
                        · {{ $activeSession->opener->name }}
                    </p>
                </div>
                <span class="lr-badge lr-badge--active">{{ __('cash.session_status.open') }}</span>
            </div>
            <div class="lr-card__body">
                <div class="lr-cash-stats">
                    <div class="lr-cash-stat">
                        <span><i class="bi bi-cash-stack"></i></span>
                        <div>
                            <small>{{ __('cash.dashboard.payments') }}</small>
                            <strong>{{ $activeSession->payments->count() }}</strong>
                        </div>
                    </div>
                    <div class="lr-cash-stat">
                        <span class="is-accent"><i class="bi bi-receipt"></i></span>
                        <div>
                            <small>{{ __('cash.dashboard.orders_with_balance') }}</small>
                            <strong>{{ $this->pendingOrders->count() }}</strong>
                        </div>
                    </div>
                </div>

                <h4 class="h6 mb-3">{{ __('cash.dashboard.by_currency') }}</h4>
                <div class="lr-cash-currency-grid">
                    @foreach ($this->currencySummary as $row)
                        <article class="lr-cash-currency">
                            <div class="lr-cash-currency__head">
                                <span class="lr-cash-currency__code">{{ $row['currency']->value }}</span>
                                <span class="lr-text-small">{{ $row['currency']->label() }} ({{ $row['currency']->symbol() }})</span>
                            </div>
                            <dl>
                                <div>
                                    <dt>{{ __('cash.dashboard.opening') }}</dt>
                                    <dd>{{ $row['currency']->format($row['opening'], app()->getLocale()) }}</dd>
                                </div>
                                <div>
                                    <dt>{{ __('cash.checkout.payments_history') }}</dt>
                                    <dd>{{ $row['currency']->format($row['paid'], app()->getLocale()) }}</dd>
                                </div>
                                <div class="is-expected">
                                    <dt>{{ __('cash.dashboard.expected') }}</dt>
                                    <dd>{{ $row['currency']->format($row['expected'], app()->getLocale()) }}</dd>
                                </div>
                            </dl>
                        </article>
                    @endforeach
                </div>

                <h4 class="h6 mb-3 mt-4">{{ __('cash.dashboard.pending_orders') }}</h4>
                @if ($this->pendingOrders->isEmpty())
                    <p class="lr-text-muted mb-0">{{ __('cash.dashboard.no_pending') }}</p>
                @else
                    <div class="lr-cash-pending">
                        @foreach ($this->pendingOrders as $pending)
                            <a href="{{ route('cash.checkout', $pending) }}" class="lr-cash-pending__row">
                                <i class="bi bi-receipt"></i>
                                <strong>{{ $pending->session?->table?->name ?? '—' }}</strong>
                                <span>{{ $pending->session?->guest_count ?? 0 }} {{ __('pos.guests') }}</span>
                                <b>{{ $pending->currency->format($pending->balance(), app()->getLocale()) }}</b>
                                <i class="bi bi-chevron-right"></i>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        <section class="lr-card">
            <div class="lr-card__header">
                <div>
                    <h3>{{ __('cash.dashboard.close_session') }}</h3>
                    <p id="counted-hint">{{ __('cash.dashboard.counted_hint') }}</p>
                </div>
                <span class="lr-badge">
                    <i class="bi bi-clipboard-check"></i> {{ __('cash.dashboard.counted') }}
                </span>
            </div>
            <div class="lr-card__body">
                <form wire:submit="closeSession">
                    <div class="lr-form-grid lr-cash-money-grid">
                        @foreach ($activeSession->currencies as $row)
                            <div class="lr-cash-money">
                                <div class="lr-cash-money__head">
                                    <span class="lr-cash-money__code">{{ $row->currency->value }}</span>
                                    <label class="lr-cash-money__name" for="counted-{{ $row->currency->value }}">
                                        {{ $row->currency->label() }}
                                    </label>
                                </div>
                                <div class="lr-cash-money-input">
                                    <input id="counted-{{ $row->currency->value }}" type="text" inputmode="decimal"
                                        wire:model="counted.{{ $row->currency->value }}" class="form-control"
                                        placeholder="{{ $row->opening_amount }}" aria-describedby="counted-hint">
                                    <span>{{ $row->currency->symbol() }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="lr-cash-money-actions">
                        <button type="button" class="btn btn-outline-danger btn-lg"
                            wire:click="closeSession"
                            wire:confirm="{{ __('common.confirm') }}: {{ __('cash.dashboard.close_session') }}?">
                            <i class="bi bi-lock"></i> {{ __('cash.dashboard.close_session') }}
                        </button>
                    </div>
                </form>
            </div>
        </section>
    @endif

    <section class="lr-card mt-4">
        <div class="lr-card__header">
            <div>
                <h3><i class="bi bi-clock-history"></i> {{ __('cash.dashboard.history') }}</h3>
                <p>{{ __('cash.dashboard.collected') }} · {{ __('cash.dashboard.payments') }}</p>
            </div>
        </div>
        <div class="lr-card__body">
            @if ($this->history === [])
                <p class="lr-text-muted mb-0">{{ __('cash.dashboard.no_history') }}</p>
            @else
                <div class="lr-shift-history">
                    @foreach ($this->history as $entry)
                        @php $shift = $entry['session']; @endphp
                        <details class="lr-shift-history__item" wire:key="shift-{{ $shift->id }}">
                            <summary>
                                <span class="lr-shift-history__id">{{ __('cash.dashboard.shift') }} #{{ $shift->id }}</span>
                                <span class="lr-text-small">{{ $shift->opened_at->translatedFormat('d M Y H:i') }}</span>
                                <span class="lr-badge {{ $shift->closed_at ? 'lr-badge--active' : '' }}">
                                    {{ $shift->closed_at ? __('cash.session_status.closed') : __('cash.session_status.open') }}
                                </span>
                                <span class="lr-shift-history__count">{{ $entry['payments_count'] }}</span>
                                <i class="bi bi-chevron-down"></i>
                            </summary>
                            <div class="lr-shift-history__detail">
                                @foreach ($shift->currencies as $currencyRow)
                                    @php
                                        $code = $currencyRow->currency->value;
                                        $amount = $entry['collected'][$code] ?? '0';
                                    @endphp
                                    <div class="lr-shift-history__currency">
                                        <span class="lr-shift-history__code">{{ $code }}</span>
                                        <div>
                                            <small>{{ $currencyRow->currency->label() }} · {{ __('cash.dashboard.collected') }}</small>
                                            <strong>{{ $currencyRow->currency->format($amount, app()->getLocale()) }}</strong>
                                        </div>
                                        <span class="lr-text-small lr-text-muted">
                                            {{ __('cash.dashboard.opening') }}: {{ $currencyRow->currency->format($currencyRow->opening_amount, app()->getLocale()) }}
                                        </span>
                                    </div>
                                @endforeach
                                <a href="{{ route('reports.cash') }}" class="btn btn-soft btn-sm w-100">
                                    <i class="bi bi-bar-chart"></i> {{ __('cash.dashboard.details') }}
                                </a>
                            </div>
                        </details>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
</div>
