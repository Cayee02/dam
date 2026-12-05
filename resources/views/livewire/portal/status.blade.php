<?php

use App\Models\Order;
use App\Models\RestaurantProfile;
use App\Models\TableQrCode;
use function Livewire\Volt\{computed, layout, mount, state, with};

layout('layouts.portal');

with(fn (): array => ['restaurant' => RestaurantProfile::current()]);

state([
    'token' => fn () => (string) request()->route('token'),
    'orderId' => fn () => request()->query('order'),
]);

$qr = computed(fn () => TableQrCode::query()
    ->with('table')
    ->where('token', $this->token)
    ->where('status', 'active')
    ->first());

$order = computed(function () {
    if (! $this->qr || ! $this->orderId) {
        return null;
    }

    return Order::query()
        ->with(['items' => fn ($query) => $query->whereNotIn('status', ['cancelled'])])
        ->whereKey($this->orderId)
        ->where('table_session_id', $this->qr->table?->activeSession?->id)
        ->first();
});

?>

<div class="lr-portal-page">
    @if (! $this->qr || ! $this->order)
        <section class="lr-portal-invalid">
            <span class="lr-portal-invalid__icon"><i class="bi bi-question-circle"></i></span>
            <h1>{{ __('portal.status.not_found') }}</h1>
            <p>{{ __('portal.invalid_qr.message') }}</p>
        </section>
    @else
        <header class="lr-portal-top">
            <a href="{{ route('portal.table', $this->qr->token) }}" class="lr-portal-back" aria-label="{{ __('portal.menu.back') }}"><i class="bi bi-arrow-left"></i></a>
            <div class="lr-portal-top__brand">
                @if ($restaurant->logoUrl())
                    <img src="{{ $restaurant->logoUrl() }}" alt="{{ $restaurant->commercial_name }}">
                @else
                    <span class="lr-portal-top__initials">{{ $restaurant->initials() }}</span>
                @endif
                <span>{{ $restaurant->commercial_name }}</span>
            </div>
        </header>

        <section class="lr-portal-status">
            <span class="lr-portal-status__icon"><i class="bi bi-check2-circle"></i></span>
            <h1>{{ __('portal.status.title') }}</h1>
            <p>{{ __('portal.status.subtitle', ['table' => $this->qr->table?->name]) }}</p>
            <span class="lr-badge {{ $this->order->digital_status?->badgeClass() ?? '' }}">
                {{ $this->order->digital_status?->label() ?? __('pos.item_status.draft') }}
            </span>
        </section>

        <section class="lr-portal-cart-lines">
            @foreach ($this->order->activeItems() as $item)
                <article class="lr-portal-cart-line">
                    <div class="lr-portal-cart-line__main">
                        <strong><x-menu-code :code="$item->menu_code" compact /> {{ \App\Support\Quantity::format($item->quantity) }} × {{ $item->product_name }}</strong>
                        @if ($item->observation)<small>{{ $item->observation }}</small>@endif
                    </div>
                    <div class="lr-portal-cart-line__actions">
                        <strong>{{ $item->formattedTotal(app()->getLocale()) }}</strong>
                    </div>
                </article>
            @endforeach
        </section>

        @if (($restaurant->smartDiningSettings()['digital_orders_enabled'] ?? true))
            <div wire:poll.visible.12s class="lr-portal-status-poll"></div>
        @endif

        <p class="lr-portal-hint">{{ __('portal.cart.not_fiscal') }}</p>
    @endif
</div>
