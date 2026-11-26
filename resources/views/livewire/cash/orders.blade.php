<?php

use App\Enums\OrderStatus;
use Brick\Math\BigDecimal;
use function Livewire\Volt\{computed, layout, state};

layout('layouts.admin');

state(['search' => '']);

$orders = computed(function () {
    return \App\Models\Order::query()
        ->with(['session.table', 'payments'])
        ->where('status', OrderStatus::Open->value)
        ->when($this->search !== '', function ($query) {
            $query->whereHas('session.table', fn ($sub) => $sub->where('name', 'like', '%'.$this->search.'%'));
        })
        ->latest()
        ->get()
        ->filter(fn ($order) => BigDecimal::of($order->balance())->compareTo(BigDecimal::zero()) > 0);
});

$clearFilters = function (): void {
    $this->reset(['search']);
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

    <section class="lr-card">
        <div class="lr-card__body">
            <div class="row g-2 mb-4">
                <div class="col-12 col-md-8">
                    <label class="form-label" for="cash-order-search">{{ __('common.search') }}</label>
                    <input id="cash-order-search" type="search" wire:model.live.debounce.300ms="search"
                        placeholder="{{ __('cash.orders.search_placeholder') }}" class="form-control">
                </div>
                <div class="col-12 col-md-4 d-flex align-items-end">
                    <button type="button" class="btn btn-soft w-100" wire:click="clearFilters">{{ __('common.reset') }}</button>
                </div>
            </div>

            @if ($this->orders->isEmpty())
                <div class="lr-empty">
                    <span class="lr-empty__icon"><i class="bi bi-receipt"></i></span>
                    <h3>{{ __('cash.orders.empty') }}</h3>
                    <p>{{ __('cash.orders.empty_hint') }}</p>
                </div>
            @else
                <div class="table-responsive lr-table-responsive">
                    <table class="table lr-table align-middle">
                        <thead>
                            <tr>
                                <th>{{ __('cash.orders.table') }}</th>
                                <th>{{ __('cash.orders.guests') }}</th>
                                <th>{{ __('cash.orders.total') }}</th>
                                <th>{{ __('cash.orders.paid') }}</th>
                                <th>{{ __('cash.orders.balance') }}</th>
                                <th class="text-end">{{ __('common.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->orders as $order)
                                <tr wire:key="cash-order-{{ $order->id }}">
                                    <td class="fw-bold">{{ $order->session?->table?->name ?? '—' }}</td>
                                    <td>{{ $order->session?->guest_count ?? '—' }}</td>
                                    <td>{{ $order->formattedTotal(app()->getLocale()) }}</td>
                                    <td>{{ $order->formattedPaid(app()->getLocale()) }}</td>
                                    <td class="fw-bold">{{ $order->formattedBalance(app()->getLocale()) }}</td>
                                    <td>
                                        <a href="{{ route('cash.checkout', $order) }}" class="btn btn-primary btn-sm">
                                            <i class="bi bi-cash"></i> {{ __('cash.orders.checkout') }}
                                        </a>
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
