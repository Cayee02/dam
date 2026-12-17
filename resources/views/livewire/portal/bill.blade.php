<?php

use App\Enums\Currency;
use App\Models\RestaurantProfile;
use App\Models\TableQrCode;
use App\Services\CurrencyService;
use App\Support\Money;
use function Livewire\Volt\{computed, layout, mount, state, with};

layout('layouts.portal');

state([
    'token' => fn () => (string) request()->route('token'),
    'qr' => null,
]);

with(fn (): array => ['restaurant' => RestaurantProfile::current()]);

mount(function (string $token) {
    $qr = app(\App\Services\CustomerPortalService::class)->resolve($token);

    abort_unless($qr, 404);

    $this->qr = $qr;
    $this->token = $token;
});

$order = computed(function () {
    $session = $this->qr?->table?->activeSession;

    if (! $session) {
        return null;
    }

    return $session->activeOrders()
        ->with(['items.modifiers', 'payments.refunds'])
        ->first();
});

$lines = computed(fn () => $this->order?->activeItems()->sortBy('added_at') ?? collect());

$total = computed(fn () => $this->order?->total() ?? '0');

$equivalents = computed(function (): array {
    $base = RestaurantProfile::current()->base_currency;
    $service = app(CurrencyService::class);
    $rows = [];

    foreach ([Currency::PYG, Currency::USD, Currency::BRL] as $currency) {
        try {
            $converted = $service->convert($this->total(), $base, $currency);
            $value = $currency->format($converted, app()->getLocale());
        } catch (\RuntimeException $exception) {
            $value = '—';
        }

        $rows[] = ['code' => $currency->value, 'label' => $currency->label(), 'value' => $value];
    }

    return $rows;
});

?>

<div class="lr-portal-page">
    @if (! $this->qr || ! $this->order)
        <section class="lr-portal-invalid">
            <span class="lr-portal-invalid__icon"><i class="bi bi-receipt"></i></span>
            <h1>{{ __('portal.bill.empty') }}</h1>
            <p>{{ __('portal.bill.empty_hint') }}</p>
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

        <section class="lr-portal-menu-head">
            <span class="lr-portal-hero__table"><i class="bi bi-grid-3x3"></i> {{ __('portal.table') }} {{ $this->qr->table?->name }}</span>
            <h1>{{ __('portal.bill.title') }}</h1>
            <p>{{ __('portal.bill.subtitle') }}</p>
        </section>

        <section class="lr-portal-bill-lines">
            @foreach ($this->lines as $item)
                <article class="lr-portal-bill-line">
                    <div>
                        <strong><x-menu-code :code="$item->menu_code" compact /> {{ \App\Support\Quantity::format($item->quantity) }} × {{ $item->product_name }}</strong>
                        @foreach ($item->modifiers as $modifier)
                            <span class="lr-badge"><i class="bi bi-plus"></i> {{ $modifier->modifier_name }}</span>
                        @endforeach
                        @if ($item->observation)
                            <small><i class="bi bi-chat-left-text"></i> {{ $item->observation }}</small>
                        @endif
                        <small><i class="bi bi-clock"></i> {{ $item->added_at->translatedFormat('H:i') }}</small>
                    </div>
                    <b>{{ $item->formattedTotal(app()->getLocale()) }}</b>
                </article>
            @endforeach
        </section>

        <section class="lr-portal-total">
            <span>{{ __('pos.total') }}</span>
            <strong>{{ Money::format($this->total(), null, app()->getLocale()) }}</strong>
        </section>

        <section class="lr-portal-currencies">
            @foreach ($this->equivalents as $equivalent)
                <div>
                    <span>{{ $equivalent['code'] }} · {{ $equivalent['label'] }}</span>
                    <strong>{{ $equivalent['value'] }}</strong>
                </div>
            @endforeach
        </section>

        <p class="lr-portal-hint">{{ __('portal.bill.not_fiscal') }}</p>
    @endif
</div>
