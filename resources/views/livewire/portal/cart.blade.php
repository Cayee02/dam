<?php

use App\Models\RestaurantProfile;
use App\Models\TableQrCode;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use function Livewire\Volt\{computed, layout, mount, state, with};

layout('layouts.portal');

with(fn (): array => ['restaurant' => RestaurantProfile::current()]);

state([
    'token' => fn () => (string) request()->route('token'),
    'qrId' => null,
]);

mount(function (string $token) {
    $qr = app(\App\Services\CustomerPortalService::class)->resolve($token);
    abort_unless($qr, 404);
    $this->qrId = $qr->id;
});

$qr = computed(fn () => $this->qrId ? TableQrCode::query()->with('table')->find($this->qrId) : null);

$customer = computed(function () {
    if (! $this->qr) {
        return null;
    }

    return app(\App\Services\CustomerPortalService::class)->touchCustomerSession($this->qr)['session'];
});

$lines = computed(fn () => $this->customer
    ? app(\App\Services\DigitalCartService::class)->detailed($this->customer, app()->getLocale())
    : []);

$total = computed(function (): string {
    $sum = BigDecimal::zero();

    foreach ($this->lines as $line) {
        $sum = $sum->plus($line['line_total']);
    }

    return $sum->toScale(4, RoundingMode::HalfUp)->__toString();
});

$changeQuantity = function (string $lineId, int $quantity): void {
    if ($this->customer) {
        app(\App\Services\DigitalCartService::class)->updateQuantity($this->customer, $lineId, $quantity);
    }
};

$removeLine = function (string $lineId): void {
    if ($this->customer) {
        app(\App\Services\DigitalCartService::class)->remove($this->customer, $lineId);
        $this->dispatch('toast', message: __('portal.cart.removed'), type: 'success');
    }
};

$submit = function () {
    if (! $this->customer) {
        return;
    }

    $order = app(\App\Services\DigitalOrderService::class)->submit($this->customer);

    return redirect()->route('portal.status', ['token' => $this->qr->token, 'order' => $order->id]);
};

?>

<div class="lr-portal-page">
    <header class="lr-portal-top">
        <a href="{{ route('portal.menu', $this->qr->token) }}" class="lr-portal-back" aria-label="{{ __('portal.menu.back') }}">
            <i class="bi bi-arrow-left"></i>
        </a>
        <div class="lr-portal-top__brand">
            @if ($restaurant->logoUrl())
                <img src="{{ $restaurant->logoUrl() }}" alt="{{ $restaurant->commercial_name }}">
            @else
                <span class="lr-portal-top__initials">{{ $restaurant->initials() }}</span>
            @endif
            <span>{{ $restaurant->commercial_name }}</span>
        </div>
        <div class="lr-portal-langs">
            @foreach (config('restaurant.locales') as $code => $locale)
                <a href="{{ route('locale.update', $code) }}" class="{{ app()->getLocale() === $code ? 'is-active' : '' }}">{{ $locale['short'] }}</a>
            @endforeach
        </div>
    </header>

    <section class="lr-portal-menu-head">
        <span class="lr-portal-hero__table"><i class="bi bi-grid-3x3"></i> {{ __('portal.table') }} {{ $this->qr->table?->name }}</span>
        <h1>{{ __('portal.cart.title') }}</h1>
        <p>{{ __('portal.cart.subtitle') }}</p>
    </section>

    @if ($this->lines === [])
        <div class="lr-portal-empty">
            <i class="bi bi-cart3"></i>
            <p>{{ __('portal.cart.empty') }}</p>
            <a href="{{ route('portal.menu', $this->qr->token) }}" class="lr-portal-primary">{{ __('portal.welcome.view_menu') }}</a>
        </div>
    @else
        <section class="lr-portal-cart-lines">
            @foreach ($this->lines as $line)
                <article class="lr-portal-cart-line" wire:key="cart-{{ $line['id'] }}">
                    <div class="lr-portal-cart-line__main">
                        <strong><x-menu-code :code="$line['menu_code'] ?? null" compact /> {{ $line['name'] }}</strong>
                        @foreach ($line['modifier_names'] as $modifierName)
                            <span class="lr-badge"><i class="bi bi-plus"></i> {{ $modifierName }}</span>
                        @endforeach
                        @if ($line['observation'])
                            <small><i class="bi bi-chat-left-text"></i> {{ $line['observation'] }}</small>
                        @endif
                    </div>
                    <div class="lr-portal-stepper">
                        <button type="button" wire:click="changeQuantity('{{ $line['id'] }}', {{ (int) $line['quantity'] - 1 }})">−</button>
                        <strong>{{ $line['quantity'] }}</strong>
                        <button type="button" wire:click="changeQuantity('{{ $line['id'] }}', {{ (int) $line['quantity'] + 1 }})">+</button>
                    </div>
                    <div class="lr-portal-cart-line__actions">
                        <strong>{{ \App\Enums\Currency::from($restaurant->base_currency->value)->format($line['line_total'], app()->getLocale()) }}</strong>
                        <button type="button" wire:click="removeLine('{{ $line['id'] }}')" aria-label="{{ __('common.delete') }}">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </article>
            @endforeach
        </section>

        <section class="lr-portal-total">
            <span>{{ __('pos.total') }}</span>
            <strong>{{ \App\Enums\Currency::from($restaurant->base_currency->value)->format($this->total, app()->getLocale()) }}</strong>
        </section>

        <button type="button" class="lr-portal-primary" wire:click="submit" wire:loading.attr="disabled">
            <i class="bi bi-send"></i> {{ __('portal.cart.submit') }}
        </button>
        <p class="lr-portal-hint">{{ __('portal.cart.not_fiscal') }}</p>
    @endif
</div>
