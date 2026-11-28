<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ $restaurant->primary_color }}">
    <meta name="description" content="{{ __('pos.title') }} · {{ $restaurant->commercial_name }}">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/icons/icon-192.png">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">

    <title>{{ __('pos.title') }} · {{ $restaurant->commercial_name }}</title>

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

<body class="lr-pos" data-confirm-title="{{ __('common.confirm') }}" data-confirm-ok="{{ __('common.confirm') }}" data-confirm-cancel="{{ __('common.cancel') }}">
    <x-preloader :restaurant="$restaurant" />

    <header class="lr-pos-topbar">
        <a class="lr-pos-brand" href="{{ route('dashboard') }}" aria-label="{{ __('pos.back_to_admin') }}">
            <span class="lr-pos-brand__logo">
                @if ($restaurant->logoUrl())
                    <img src="{{ $restaurant->logoUrl() }}" alt="{{ $restaurant->commercial_name }}">
                @else
                    {{ $restaurant->initials() }}
                @endif
            </span>
            <span class="lr-pos-brand__text">
                <span class="lr-pos-brand__name">{{ $restaurant->commercial_name }}</span>
                <span class="lr-pos-brand__sub">{{ __('pos.title') }}</span>
            </span>
        </a>

        <div class="lr-pos-topbar__actions">
            @can('view-service-requests')
                <livewire:attention-bell />
            @endcan

            <a class="btn btn-soft btn-sm" href="{{ route('pos.tables') }}" wire:navigate>
                <i class="bi bi-grid-3x3"></i>
                <span class="d-none d-sm-inline">{{ __('pos.tables_title') }}</span>
            </a>

            <div class="dropdown">
                <button class="lr-icon-btn dropdown-toggle" type="button" data-bs-toggle="dropdown"
                    aria-expanded="false" aria-label="{{ __('common.language') }}">
                    <i class="bi bi-globe2"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    @foreach (config('restaurant.locales') as $code => $locale)
                        <li>
                            <a class="dropdown-item {{ app()->getLocale() === $code ? 'active fw-bold' : '' }}"
                                href="{{ route('locale.update', $code) }}">
                                <span class="fw-bold">{{ $locale['short'] }}</span> {{ $locale['native'] }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            <span class="lr-badge lr-badge--active d-none d-md-inline-flex" data-lr-connection
                data-online-label="{{ __('common.online') }}" data-offline-label="{{ __('common.offline') }}">
                <i class="bi bi-wifi"></i> {{ __('common.online') }}
            </span>

            <span class="lr-user-chip">
                <span class="lr-avatar lr-avatar--sm lr-avatar--brand">{{ auth()->user()->initials() }}</span>
                <span class="d-none d-md-block">
                    <span class="lr-user-chip__name">{{ auth()->user()->name }}</span>
                    <span class="lr-user-chip__role">{{ auth()->user()->role->label() }}</span>
                </span>
            </span>
        </div>
    </header>

    <main class="lr-pos-main">
        <x-toast-stack :restaurant="$restaurant" />
        {{ $slot }}
    </main>
</body>

</html>
