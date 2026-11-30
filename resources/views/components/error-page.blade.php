@props(['code' => '500'])

@php
    $code = (string) $code;

    try {
        $restaurant = \App\Models\RestaurantProfile::current();
    } catch (\Throwable $exception) {
        $restaurant = null;
    }

    $brandName = $restaurant?->commercial_name ?: config('app.name', 'Leo Restaurant');
    $hex = static fn (?string $color, string $fallback): string => is_string($color) && preg_match('/^#[0-9a-fA-F]{6}$/', $color)
        ? $color
        : $fallback;
    $primary = $hex($restaurant?->primary_color, config('restaurant.branding.primary_color', '#B83A2D'));
    $secondary = $hex($restaurant?->secondary_color, config('restaurant.branding.secondary_color', '#24564E'));
    $accent = $hex($restaurant?->accent_color, config('restaurant.branding.accent_color', '#D9A441'));

    $logoUrl = null;
    $initials = 'LR';

    if ($restaurant) {
        try {
            $logoUrl = $restaurant->logoUrl();
            $initials = $restaurant->initials();
        } catch (\Throwable $exception) {
            // La vista de error debe funcionar aunque falle el almacenamiento.
        }
    }

    $isPortal = request()->is('mesa/*');
    $copy = $isPortal && $code === '404' ? __('errors.portal_404') : __('errors.'.$code);

    if (! is_array($copy) || ! isset($copy['title'], $copy['message'], $copy['icon'])) {
        $copy = __('errors.500');
    }

    $isGuest = ! auth()->check();
    $primaryUrl = $isPortal ? null : ($isGuest ? route('login') : route('dashboard'));
    $primaryLabel = $isGuest ? __('errors.actions.login') : __('errors.actions.dashboard');
    $showLogout = ! $isGuest && ! $isPortal && $code === '403';
    $showRetry = ! $isPortal && in_array($code, ['500', '503'], true);
    $showBrand = false;

    if ($restaurant) {
        try {
            $showBrand = (bool) ($restaurant->smartDiningSettings()['brand_enabled'] ?? true);
        } catch (\Throwable $exception) {
            $showBrand = false;
        }
    }
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="{{ $primary }}">
    <meta name="description" content="{{ $brandName }}">
    <title>{{ $code }} · {{ $copy['title'] }} · {{ $brandName }}</title>

    @if (file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif

    <style>
        :root {
            --lr-primary: {{ $primary }};
            --lr-primary-dark: color-mix(in srgb, {{ $primary }} 78%, #000);
            --lr-primary-soft: color-mix(in srgb, {{ $primary }} 11%, #fff);
            --lr-secondary: {{ $secondary }};
            --lr-accent: {{ $accent }};
        }
    </style>
</head>

<body class="lr-error {{ $isPortal ? 'lr-error--portal' : '' }}">
    <main class="lr-error__main">
        <section class="lr-error__card" role="alert" aria-labelledby="lr-error-title">
            <header class="lr-error__brand">
                <span class="lr-error__logo">
                    @if ($logoUrl)
                        <img src="{{ $logoUrl }}" alt="{{ $brandName }}">
                    @else
                        {{ $initials }}
                    @endif
                </span>
                <span class="lr-error__brand-name">{{ $brandName }}</span>
            </header>

            <div class="lr-error__body">
                <span class="lr-error__icon" aria-hidden="true"><i class="bi bi-{{ $copy['icon'] }}"></i></span>
                <p class="lr-error__code">{{ __('errors.code', ['code' => $code]) }}</p>
                <h1 id="lr-error-title">{{ $copy['title'] }}</h1>
                <p class="lr-error__message">{{ $copy['message'] }}</p>
                <p class="lr-error__hint">
                    {{ $isPortal ? __('errors.portal.hint') : ($copy['hint'] ?? __('errors.support_hint')) }}
                </p>

                <div class="lr-error__actions">
                    @if ($primaryUrl)
                        <a class="lr-error__button lr-error__button--primary" href="{{ $primaryUrl }}">
                            <i class="bi bi-house-door"></i> {{ $primaryLabel }}
                        </a>
                    @endif

                    @if ($showRetry)
                        <button type="button" class="lr-error__button lr-error__button--outline" onclick="window.location.reload()">
                            <i class="bi bi-arrow-clockwise"></i> {{ __('errors.actions.retry') }}
                        </button>
                    @endif

                    @if ($showLogout)
                        <form method="POST" action="{{ route('logout') }}" class="lr-error__logout">
                            @csrf
                            <button type="submit" class="lr-error__button lr-error__button--quiet">
                                <i class="bi bi-box-arrow-right"></i> {{ __('errors.actions.logout') }}
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            @if ($showBrand)
                <footer class="lr-error__footer">
                    <span>{{ __('portal.powered_by') }}</span>
                    <a href="https://leo-systems-py.com" target="_blank" rel="noopener noreferrer">
                        Leo Systems <i class="bi bi-box-arrow-up-right"></i>
                    </a>
                </footer>
            @endif
        </section>
    </main>
</body>

</html>
