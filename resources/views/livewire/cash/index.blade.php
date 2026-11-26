<?php

use App\Enums\Currency;
use App\Services\AuditLogger;
use App\Services\CashSessionService;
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

$session = computed(fn () => app(CashSessionService::class)->current()?->load('currencies', 'payments.method'));

$pendingOrders = computed(fn () => \App\Models\Order::query()
    ->with(['session.table'])
    ->where('status', \App\Enums\OrderStatus::Open->value)
    ->get()
    ->filter(fn ($order) => \Brick\Math\BigDecimal::of($order->balance())->compareTo(\Brick\Math\BigDecimal::zero()) > 0));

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
            </div>
            <div class="lr-card__body">
                <form wire:submit="openSession">
                    <div class="lr-form-grid">
                        @foreach (Currency::cases() as $currency)
                            <div>
                                <label class="form-label" for="opening-{{ $currency->value }}">
                                    {{ __('cash.dashboard.opening') }} · {{ $currency->label() }} ({{ $currency->symbol() }})
                                </label>
                                <input id="opening-{{ $currency->value }}" type="text" inputmode="decimal"
                                    wire:model="opening.{{ $currency->value }}" class="form-control" placeholder="0">
                            </div>
                        @endforeach
                    </div>
                    <div class="d-flex justify-content-end mt-3">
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
                <div class="row g-3 mb-4">
                    <div class="col-12 col-md-6">
                        <div class="lr-stat">
                            <span class="lr-stat__icon"><i class="bi bi-cash-stack"></i></span>
                            <div>
                                <p class="lr-stat__label">{{ __('cash.dashboard.payments') }}</p>
                                <p class="lr-stat__value">{{ $activeSession->payments->count() }}</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="lr-stat">
                            <span class="lr-stat__icon is-accent"><i class="bi bi-receipt"></i></span>
                            <div>
                                <p class="lr-stat__label">{{ __('cash.dashboard.orders_with_balance') }}</p>
                                <p class="lr-stat__value">{{ $this->pendingOrders->count() }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <h4 class="h6 mb-3">{{ __('cash.dashboard.by_currency') }}</h4>
                <div class="table-responsive lr-table-responsive">
                    <table class="table lr-table align-middle">
                        <thead>
                            <tr>
                                <th>{{ __('common.currency') }}</th>
                                <th>{{ __('cash.dashboard.opening') }}</th>
                                <th>{{ __('cash.checkout.payments_history') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($activeSession->currencies as $row)
                                <tr>
                                    <td class="fw-bold">{{ $row->currency->value }} ({{ $row->currency->symbol() }})</td>
                                    <td>{{ $row->currency->format($row->opening_amount, app()->getLocale()) }}</td>
                                    <td>
                                        @php
                                            $paid = \Brick\Math\BigDecimal::zero();
                                            foreach ($activeSession->payments as $payment) {
                                                if ($payment->currency === $row->currency) {
                                                    $paid = $paid->plus($payment->amount);
                                                }
                                            }
                                        @endphp
                                        {{ $row->currency->format($paid->__toString(), app()->getLocale()) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <section class="lr-card">
            <div class="lr-card__header">
                <div>
                    <h3>{{ __('cash.dashboard.close_session') }}</h3>
                    <p>{{ __('cash.dashboard.subtitle') }}</p>
                </div>
            </div>
            <div class="lr-card__body">
                <form wire:submit="closeSession">
                    <div class="lr-form-grid">
                        @foreach ($activeSession->currencies as $row)
                            <div>
                                <label class="form-label" for="counted-{{ $row->currency->value }}">
                                    {{ __('cash.dashboard.counted') }} · {{ $row->currency->label() }} ({{ $row->currency->symbol() }})
                                </label>
                                <input id="counted-{{ $row->currency->value }}" type="text" inputmode="decimal"
                                    wire:model="counted.{{ $row->currency->value }}" class="form-control"
                                    value="{{ $row->opening_amount }}">
                            </div>
                        @endforeach
                    </div>
                    <div class="d-flex justify-content-end mt-3">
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
</div>
