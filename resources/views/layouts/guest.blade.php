<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ $restaurant->primary_color }}">
    <meta name="description" content="{{ $restaurant->commercial_name }} — {{ __('auth.login_subtitle') }}">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/icons/icon-192.png">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">

    <title>{{ __('auth.login') }} · {{ $restaurant->commercial_name }}</title>

    @php
        $hex = fn (?string $color, string $fallback): string => is_string($color) && preg_match('/^#[0-9a-fA-F]{6}$/', $color)
            ? $color
            : $fallback;
        $primary = $hex($restaurant->primary_color, config('restaurant.branding.primary_color'));
        $secondary = $hex($restaurant->secondary_color, config('restaurant.branding.secondary_color'));
        $accent = $hex($restaurant->accent_color, config('restaurant.branding.accent_color'));
    @endphp

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        :root {
            --lr-primary: {{ $primary }};
            --lr-primary-dark: color-mix(in srgb, {{ $primary }} 78%, #000);
            --lr-primary-soft: color-mix(in srgb, {{ $primary }} 11%, #fff);
            --lr-secondary: {{ $secondary }};
            --lr-secondary-soft: color-mix(in srgb, {{ $secondary }} 12%, #fff);
            --lr-accent: {{ $accent }};
            --lr-accent-soft: color-mix(in srgb, {{ $accent }} 13%, #fff);
        }
    </style>
</head>

<body class="lr-guest" data-confirm-title="{{ __('common.confirm') }}" data-confirm-ok="{{ __('common.confirm') }}" data-confirm-cancel="{{ __('common.cancel') }}">
    <x-preloader :restaurant="$restaurant" />

    <main class="lr-auth">
        <x-toast-stack :restaurant="$restaurant" />

        <section class="lr-auth__brand">
            <div class="lr-auth__brand-top">
                <span class="lr-auth__logo">
                    @if ($restaurant->logoUrl())
                        <img src="{{ $restaurant->logoUrl() }}" alt="{{ $restaurant->commercial_name }}">
                    @else
                        {{ $restaurant->initials() }}
                    @endif
                </span>
                <span>
                    <span class="lr-auth__brand-name">{{ $restaurant->commercial_name }}</span>
                    <span class="lr-auth__brand-tagline">{{ $restaurant->tagline ?: __('auth.brand_feature_languages') }}</span>
                </span>
            </div>

            <div>
                <h2 class="lr-auth__headline">{{ __('auth.brand_headline') }}</h2>
                <p class="lr-auth__subline">{{ __('auth.brand_subtitle') }}</p>

                <div class="lr-auth__features">
                    <span class="lr-auth__feature"><i class="bi bi-tapp"></i> {{ __('auth.brand_feature_pos') }}</span>
                    <span class="lr-auth__feature"><i class="bi bi-fire"></i> {{ __('auth.brand_feature_kitchen') }}</span>
                    <span class="lr-auth__feature"><i class="bi bi-credit-card"></i> {{ __('auth.brand_feature_payments') }}</span>
                    <span class="lr-auth__feature"><i class="bi bi-translate"></i> {{ __('auth.brand_feature_languages') }}</span>
                </div>
            </div>

            <p class="lr-auth__brand-footer">
                <a href="https://leo-systems-py.com" target="_blank" rel="noopener noreferrer">
                    {{ __('auth.brand_footer') }} <i class="bi bi-box-arrow-up-right"></i>
                </a>
            </p>
        </section>

        <section class="lr-auth__panel">
            <div class="lr-auth__card">
                {{ $slot }}

                <div class="lr-auth__locale" aria-label="{{ __('common.language') }}">
                    @foreach (config('restaurant.locales') as $code => $locale)
                        <a href="{{ route('locale.update', $code) }}"
                            class="{{ app()->getLocale() === $code ? 'is-active' : '' }}"
                            lang="{{ $locale['html'] }}">
                            {{ $locale['short'] }}
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    </main>
</body>

</html>
