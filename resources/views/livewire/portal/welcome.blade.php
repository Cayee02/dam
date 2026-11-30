<?php

use App\Models\RestaurantProfile;
use App\Models\TableQrCode;
use function Livewire\Volt\{computed, layout, mount, state, with};

layout('layouts.portal');

with(fn (): array => [
    'restaurant' => RestaurantProfile::current(),
    'settings' => RestaurantProfile::current()->smartDiningSettings(),
]);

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

$customer = computed(fn () => $this->qr
    ? app(\App\Services\CustomerPortalService::class)->touchCustomerSession($this->qr)['session']
    : null);

$requestService = function (string $type): void {
    if (! $this->qr || ! $this->customer) {
        return;
    }

    try {
        app(\App\Services\ServiceRequestService::class)->create(
            $this->qr,
            $this->customer,
            \App\Enums\ServiceRequestType::from($type),
        );

        $this->dispatch('toast', message: __('service_requests.sent'), type: 'success');
    } catch (\RuntimeException $exception) {
        $this->dispatch('toast', message: $exception->getMessage(), type: 'danger');
    }
};

?>

<div class="lr-portal-page lr-welcome">
    @if (! $this->qr)
        <section class="lr-portal-invalid">
            <span class="lr-portal-invalid__icon"><i class="bi bi-qr-code"></i></span>
            <h1>{{ __('errors.portal_404.title') }}</h1>
            <p>{{ __('errors.portal_404.message') }}</p>
            <p>{{ __('errors.portal.hint') }}</p>
        </section>
    @else
        <header class="lr-portal-top lr-welcome__top">
            <div class="lr-portal-top__brand">
                @if ($restaurant->logoUrl())
                    <img src="{{ $restaurant->logoUrl() }}" alt="{{ $restaurant->commercial_name }}">
                @else
                    <span class="lr-portal-top__initials">{{ $restaurant->initials() }}</span>
                @endif
                <span class="lr-welcome__brand-copy">
                    <strong>{{ $restaurant->commercial_name }}</strong>
                    @if (filled($restaurant->tagline))
                        <small>{{ $restaurant->tagline }}</small>
                    @endif
                </span>
            </div>
            <div class="lr-portal-langs" aria-label="{{ __('portal.language') }}">
                @foreach (config('restaurant.locales') as $code => $locale)
                    <a href="{{ route('locale.update', $code) }}"
                        class="{{ app()->getLocale() === $code ? 'is-active' : '' }}">{{ $locale['short'] }}</a>
                @endforeach
            </div>
        </header>

        <section class="lr-portal-hero lr-welcome__hero {{ $restaurant->coverUrl() ? 'lr-portal-hero--cover' : '' }}"
            @if ($restaurant->coverUrl()) style="--cover-image: url('{{ $restaurant->coverUrl() }}')" @endif>
            <span class="lr-welcome__orb lr-welcome__orb--a" aria-hidden="true"></span>
            <span class="lr-welcome__orb lr-welcome__orb--b" aria-hidden="true"></span>

            <div class="lr-welcome__hero-inner">
                <span class="lr-portal-hero__table lr-welcome__table">
                    <span class="lr-welcome__table-dot" aria-hidden="true"></span>
                    {{ __('portal.table') }} {{ $this->qr->table?->name }}
                    @if ($this->qr->table?->capacity)
                        <span class="lr-welcome__table-divider" aria-hidden="true"></span>
                        <i class="bi bi-people"></i> {{ $this->qr->table->capacity }}
                    @endif
                </span>

                <span class="lr-welcome__eyebrow">{{ __('portal.welcome.eyebrow') }}</span>
                <h1 class="lr-welcome__greeting">{{ __('portal.welcome.greeting') }}</h1>
                <p class="lr-welcome__subtitle">{{ __('portal.welcome.subtitle', ['table' => $this->qr->table?->name]) }}</p>

                @if (filled($settings['welcome_message'] ?? null))
                    <p class="lr-portal-hero__message lr-welcome__message">{{ $settings['welcome_message'] }}</p>
                @endif

                <div class="lr-portal-hero__actions lr-welcome__actions">
                    @if ($settings['digital_orders_enabled'] ?? true)
                        <a href="{{ route('portal.menu', $this->qr->token) }}" class="lr-portal-primary">
                            <span class="lr-welcome__cta-icon"><i class="bi bi-journal-text"></i></span>
                            <span class="lr-welcome__cta-copy">
                                <span class="lr-welcome__cta-label">{{ __('portal.welcome.view_menu') }}</span>
                                <span class="lr-welcome__cta-hint">{{ __('portal.welcome.menu_hint') }}</span>
                            </span>
                            <span class="lr-welcome__cta-arrow"><i class="bi bi-arrow-right"></i></span>
                        </a>
                    @endif
                    <a href="{{ route('portal.bill', $this->qr->token) }}" class="lr-portal-primary lr-portal-primary--outline">
                        <span class="lr-welcome__cta-icon"><i class="bi bi-receipt"></i></span>
                        <span class="lr-welcome__cta-copy">
                            <span class="lr-welcome__cta-label">{{ __('portal.bill.button') }}</span>
                            <span class="lr-welcome__cta-hint">{{ __('portal.welcome.bill_hint') }}</span>
                        </span>
                        <span class="lr-welcome__cta-arrow"><i class="bi bi-arrow-right"></i></span>
                    </a>
                    @if ($restaurant->menuPdfExists())
                        <a href="{{ $restaurant->menuPdfUrl() }}" target="_blank" rel="noopener noreferrer"
                            class="lr-portal-primary lr-portal-primary--outline">
                            <span class="lr-welcome__cta-icon"><i class="bi bi-file-earmark-pdf"></i></span>
                            <span class="lr-welcome__cta-copy">
                                <span class="lr-welcome__cta-label">{{ __('portal.welcome.view_pdf') }}</span>
                                <span class="lr-welcome__cta-hint">{{ __('portal.welcome.pdf_hint') }}</span>
                            </span>
                            <span class="lr-welcome__cta-arrow"><i class="bi bi-box-arrow-up-right"></i></span>
                        </a>
                    @endif
                </div>
            </div>
        </section>

        <section class="lr-welcome__attention">
            <div class="lr-welcome__section-head">
                <span class="lr-welcome__kicker">{{ __('portal.welcome.attention_kicker') }}</span>
                <h2>{{ __('portal.welcome.attention_title') }}</h2>
                <p>{{ __('portal.welcome.attention_subtitle') }}</p>
            </div>

            <div class="lr-portal-actions lr-welcome__services">
                @if ($settings['waiter_requests_enabled'] ?? true)
                    <button type="button" class="lr-portal-action lr-welcome__service" wire:click="requestService('waiter')">
                        <span class="lr-welcome__service-icon"><i class="bi bi-person"></i></span>
                        <span class="lr-welcome__service-copy">
                            <strong>{{ __('portal.welcome.call_waiter') }}</strong>
                            <small>{{ __('portal.welcome.call_waiter_hint') }}</small>
                        </span>
                        <i class="bi bi-arrow-up-right lr-welcome__service-arrow" aria-hidden="true"></i>
                    </button>
                @endif
                @if ($settings['bill_requests_enabled'] ?? true)
                    <button type="button" class="lr-portal-action lr-welcome__service" wire:click="requestService('bill')">
                        <span class="lr-welcome__service-icon"><i class="bi bi-receipt"></i></span>
                        <span class="lr-welcome__service-copy">
                            <strong>{{ __('portal.welcome.ask_bill') }}</strong>
                            <small>{{ __('portal.welcome.ask_bill_hint') }}</small>
                        </span>
                        <i class="bi bi-arrow-up-right lr-welcome__service-arrow" aria-hidden="true"></i>
                    </button>
                @endif
                <button type="button" class="lr-portal-action lr-welcome__service" wire:click="requestService('assistance')">
                    <span class="lr-welcome__service-icon"><i class="bi bi-question-circle"></i></span>
                    <span class="lr-welcome__service-copy">
                        <strong>{{ __('service_requests.type.assistance') }}</strong>
                        <small>{{ __('portal.welcome.assistance_hint') }}</small>
                    </span>
                    <i class="bi bi-arrow-up-right lr-welcome__service-arrow" aria-hidden="true"></i>
                </button>
            </div>
        </section>
    @endif
</div>
