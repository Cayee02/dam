<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ $restaurant->primary_color }}">
    <meta name="description" content="{{ $restaurant->commercial_name }} — {{ __('auth.brand_subtitle') }}">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/icons/icon-192.png">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">

    <title>{{ $restaurant->commercial_name }} · {{ __('navigation.dashboard') }}</title>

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

<body class="lr-app" data-confirm-title="{{ __('common.confirm') }}" data-confirm-ok="{{ __('common.confirm') }}" data-confirm-cancel="{{ __('common.cancel') }}">
    <x-preloader :restaurant="$restaurant" />

    <a class="lr-skip-link" href="#main-content">{{ __('common.skip_to_content') }}</a>

    <div class="lr-shell">
        <aside class="lr-sidebar" data-lr-sidebar aria-label="{{ __('navigation.administration') }}">
            <a class="lr-sidebar__brand" href="{{ route('dashboard') }}" wire:navigate>
                <span class="lr-sidebar__logo">
                    @if ($restaurant->logoUrl())
                        <img src="{{ $restaurant->logoUrl() }}" alt="{{ $restaurant->commercial_name }}">
                    @else
                        {{ $restaurant->initials() }}
                    @endif
                </span>
                <span class="min-w-0">
                    <span class="lr-sidebar__name">{{ $restaurant->commercial_name }}</span>
                    <span class="lr-sidebar__tagline">{{ $restaurant->tagline ?: __('auth.brand_feature_languages') }}</span>
                </span>
            </a>

            <nav class="lr-sidebar__nav">
                <span class="lr-nav-label">{{ __('navigation.dashboard') }}</span>

                <a href="{{ route('dashboard') }}"
                    class="lr-nav-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}">
                    <i class="bi bi-grid-1x2"></i>
                    <span>{{ __('navigation.dashboard') }}</span>
                </a>

                <span class="lr-nav-label">{{ __('navigation.operation') }}</span>

                @can('operate-pos')
                    <a href="{{ route('pos.tables') }}"
                        class="lr-nav-link {{ request()->routeIs('pos.*') ? 'is-active' : '' }}">
                        <i class="bi bi-grid-3x3"></i>
                        <span>{{ __('navigation.pos') }}</span>
                    </a>
                @endcan
                @can('manage-catalog')
                    <a href="{{ route('catalog.products.index') }}"
                        class="lr-nav-link {{ request()->routeIs('catalog.products.*') ? 'is-active' : '' }}">
                        <i class="bi bi-bag"></i>
                        <span>{{ __('navigation.products') }}</span>
                    </a>
                    <a href="{{ route('catalog.categories.index') }}"
                        class="lr-nav-link {{ request()->routeIs('catalog.categories.*') ? 'is-active' : '' }}">
                        <i class="bi bi-tags"></i>
                        <span>{{ __('navigation.categories') }}</span>
                    </a>
                    <a href="{{ route('catalog.modifier-groups.index') }}"
                        class="lr-nav-link {{ request()->routeIs('catalog.modifier-groups.*') ? 'is-active' : '' }}">
                        <i class="bi bi-list-check"></i>
                        <span>{{ __('navigation.modifier_groups') }}</span>
                    </a>
                    <a href="{{ route('catalog.modifiers.index') }}"
                        class="lr-nav-link {{ request()->routeIs('catalog.modifiers.*') ? 'is-active' : '' }}">
                        <i class="bi bi-plus-square"></i>
                        <span>{{ __('navigation.modifiers') }}</span>
                    </a>
                @endcan

                <a href="{{ route('catalog.preview') }}"
                    class="lr-nav-link {{ request()->routeIs('catalog.preview') ? 'is-active' : '' }}">
                    <i class="bi bi-grid-1x2-fill"></i>
                    <span>{{ __('navigation.preview') }}</span>
                </a>
                @can('view-kitchen')
                    <a href="{{ route('kitchen.board') }}"
                        class="lr-nav-link {{ request()->routeIs('kitchen.board') ? 'is-active' : '' }}">
                        <i class="bi bi-fire"></i>
                        <span>{{ __('navigation.kitchen') }}</span>
                    </a>
                @endcan
                @can('charge')
                    <a href="{{ route('cash.index') }}"
                        class="lr-nav-link {{ request()->routeIs('cash.*') ? 'is-active' : '' }}">
                        <i class="bi bi-cash-coin"></i>
                        <span>{{ __('navigation.cash') }}</span>
                    </a>
                @endcan
                @can('view-reports')
                    <a href="{{ route('reports.index') }}"
                        class="lr-nav-link {{ request()->routeIs('reports.index') ? 'is-active' : '' }}">
                        <i class="bi bi-bar-chart"></i>
                        <span>{{ __('navigation.reports') }}</span>
                    </a>
                    <a href="{{ route('reports.sales') }}"
                        class="lr-nav-link {{ request()->routeIs('reports.sales') ? 'is-active' : '' }}">
                        <i class="bi bi-graph-up"></i>
                        <span>{{ __('reports.sales.title') }}</span>
                    </a>
                    <a href="{{ route('reports.consumptions') }}"
                        class="lr-nav-link {{ request()->routeIs('reports.consumptions*') ? 'is-active' : '' }}">
                        <i class="bi bi-receipt-cutoff"></i>
                        <span>{{ __('reports.consumptions.nav_title') }}</span>
                    </a>
                    <a href="{{ route('reports.digital') }}"
                        class="lr-nav-link {{ request()->routeIs('reports.digital') ? 'is-active' : '' }}">
                        <i class="bi bi-qr-code"></i>
                        <span>{{ __('digital_analytics.title') }}</span>
                    </a>
                @endcan

                @can('view-cash-report')
                    <a href="{{ route('reports.cash') }}"
                        class="lr-nav-link {{ request()->routeIs('reports.cash') ? 'is-active' : '' }}">
                        <i class="bi bi-cash-coin"></i>
                        <span>{{ __('reports.cash.title') }}</span>
                    </a>
                @endcan

                <span class="lr-nav-label">{{ __('navigation.administration') }}</span>

                @can('manage-users')
                    <a href="{{ route('users.index') }}"
                        class="lr-nav-link {{ request()->routeIs('users.*') ? 'is-active' : '' }}">
                        <i class="bi bi-people"></i>
                        <span>{{ __('navigation.users') }}</span>
                    </a>
                @endcan

                @can('manage-settings')
                    <a href="{{ route('settings.edit') }}"
                        class="lr-nav-link {{ request()->routeIs('settings.edit') ? 'is-active' : '' }}">
                        <i class="bi bi-gear"></i>
                        <span>{{ __('navigation.settings') }}</span>
                    </a>
                @endcan

                @can('manage-dining')
                    <a href="{{ route('dining.areas.index') }}"
                        class="lr-nav-link {{ request()->routeIs('dining.areas.*') ? 'is-active' : '' }}">
                        <i class="bi bi-grid-3x3"></i>
                        <span>{{ __('navigation.dining') }}</span>
                    </a>
                @endcan

                @can('manage-inventory')
                    <a href="{{ route('inventory.index') }}"
                        class="lr-nav-link {{ request()->routeIs('inventory.*') ? 'is-active' : '' }}">
                        <i class="bi bi-box-seam"></i>
                        <span>{{ __('navigation.inventory') }}</span>
                    </a>
                @endcan

                @can('manage-settings')
                    <a href="{{ route('kitchen.stations.index') }}"
                        class="lr-nav-link {{ request()->routeIs('kitchen.stations.*') ? 'is-active' : '' }}">
                        <i class="bi bi-hdd-stack"></i>
                        <span>{{ __('navigation.stations') }}</span>
                    </a>
                    <a href="{{ route('settings.payment-methods') }}"
                        class="lr-nav-link {{ request()->routeIs('settings.payment-methods') ? 'is-active' : '' }}">
                        <i class="bi bi-credit-card-2-front"></i>
                        <span>{{ __('navigation.payment_methods') }}</span>
                    </a>
                    <a href="{{ route('settings.exchange-rates') }}"
                        class="lr-nav-link {{ request()->routeIs('settings.exchange-rates') ? 'is-active' : '' }}">
                        <i class="bi bi-arrow-left-right"></i>
                        <span>{{ __('navigation.exchange_rates') }}</span>
                    </a>
                    <a href="{{ route('settings.sales-print') }}"
                        class="lr-nav-link {{ request()->routeIs('settings.sales-print') ? 'is-active' : '' }}">
                        <i class="bi bi-printer"></i>
                        <span>{{ __('navigation.sales_print') }}</span>
                    </a>
                    <a href="{{ route('settings.smart-dining') }}"
                        class="lr-nav-link {{ request()->routeIs('settings.smart-dining') ? 'is-active' : '' }}">
                        <i class="bi bi-qr-code"></i>
                        <span>{{ __('navigation.smart_dining_settings') }}</span>
                    </a>
                @endcan

                @can('view-audit')
                    <a href="{{ route('audit.index') }}"
                        class="lr-nav-link {{ request()->routeIs('audit.*') ? 'is-active' : '' }}">
                        <i class="bi bi-shield-check"></i>
                        <span>{{ __('navigation.audit') }}</span>
                    </a>
                @endcan
            </nav>

            <!-- <div class="lr-sidebar__footer">
                <p class="fw-semibold text-white">{{ auth()->user()->name }}</p>
                <p>
                    <span class="lr-badge {{ auth()->user()->role->badgeClass() }}">
                        {{ auth()->user()->role->label() }}
                    </span>
                </p>
                <p class="mt-2">{{ __('common.version') }} {{ config('app.version') }}</p>
            </div> -->
        </aside>

        <div class="lr-backdrop" data-lr-backdrop></div>

        <div class="lr-main">
            <header class="lr-topbar">
                <button type="button" class="lr-icon-btn lr-sidebar-toggle" data-lr-sidebar-toggle
                    aria-label="{{ __('navigation.dashboard') }}" aria-controls="lr-sidebar" aria-expanded="false">
                    <i class="bi bi-list"></i>
                </button>

                @php
                    $section = match (true) {
                        request()->routeIs('pos.*') => __('navigation.pos'),
                        request()->routeIs('dining.*') => __('navigation.dining'),
                        request()->routeIs('kitchen.*') => __('navigation.kitchen'),
                        request()->routeIs('cash.*') => __('navigation.cash'),
                        request()->routeIs('attention.*') => __('navigation.attention'),
                        request()->routeIs('inventory.*') => __('navigation.inventory'),
                        request()->routeIs('reports.*') => __('navigation.reports'),
                        request()->routeIs('catalog.preview') => __('navigation.preview'),
                        request()->routeIs('catalog.*') => __('navigation.catalog'),
                        request()->routeIs('settings.payment-methods') => __('navigation.payment_methods'),
                        request()->routeIs('settings.exchange-rates') => __('navigation.exchange_rates'),
                        request()->routeIs('settings.sales-print') => __('navigation.sales_print'),
                        request()->routeIs('settings.printers') => __('navigation.printers'),
                        request()->routeIs('settings.smart-dining') => __('navigation.smart_dining_settings'),
                        request()->routeIs('settings.*') => __('navigation.settings'),
                        request()->routeIs('users.*') => __('navigation.users'),
                        request()->routeIs('audit.*') => __('navigation.audit'),
                        request()->routeIs('profile.*') => __('common.profile'),
                        default => __('navigation.dashboard'),
                    };
                @endphp

                <div class="lr-topbar__title">
                    <h1>{{ $section }}</h1>
                    <p>{{ $restaurant->commercial_name }} · {{ __('dashboard.eyebrow') }}</p>
                </div>

                <div class="lr-topbar__actions">
                    @can('view-service-requests')
                        <livewire:attention-bell />
                    @endcan

                    <span class="lr-badge lr-badge--active d-none d-md-inline-flex" data-lr-connection
                        data-online-label="{{ __('common.online') }}" data-offline-label="{{ __('common.offline') }}">
                        <i class="bi bi-wifi"></i> {{ __('common.online') }}
                    </span>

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
                                        <span class="fw-bold">{{ $locale['short'] }}</span>
                                        {{ $locale['native'] }}
                                        @if (app()->getLocale() === $code)
                                            <i class="bi bi-check2 ms-auto"></i>
                                        @endif
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="dropdown">
                        <button class="lr-user-chip dropdown-toggle" type="button" data-bs-toggle="dropdown"
                            aria-expanded="false">
                            <span class="lr-avatar lr-avatar--sm lr-avatar--brand">{{ auth()->user()->initials() }}</span>
                            <span>
                                <span class="lr-user-chip__name">{{ auth()->user()->name }}</span>
                                <span class="lr-user-chip__role">{{ auth()->user()->role->label() }}</span>
                            </span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <a class="dropdown-item" href="{{ route('profile.edit') }}">
                                    <i class="bi bi-person-circle"></i> {{ __('common.profile') }}
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="{{ route('docs.index') }}">
                                    <i class="bi bi-journal-text"></i> {{ __('navigation.docs') }}
                                </a>
                            </li>
                            <li>
                                <hr class="dropdown-divider">
                            </li>
                            <li>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item text-danger">
                                        <i class="bi bi-box-arrow-right"></i> {{ __('common.logout') }}
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                </div>
            </header>

            <main id="main-content" class="lr-content">
                <x-toast-stack :restaurant="$restaurant" />
                {{ $slot ?? '' }}
                @yield('content')
            </main>
        </div>
    </div>
</body>

</html>
