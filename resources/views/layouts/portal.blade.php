<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ $restaurant->primary_color }}">
    <meta name="description" content="{{ $restaurant->commercial_name }} · {{ __('portal.meta_description') }}">
    <link rel="manifest" href="{{ $manifestUrl }}">
    <link rel="icon" href="/icons/icon-192.png">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        :root {
            --lr-primary: {{ $restaurant->primary_color }};
            --lr-primary-dark: color-mix(in srgb, {{ $restaurant->primary_color }} 78%, #000);
            --lr-primary-soft: color-mix(in srgb, {{ $restaurant->primary_color }} 11%, #fff);
            --lr-secondary: {{ $restaurant->secondary_color }};
            --lr-accent: {{ $restaurant->accent_color }};
        }
    </style>
</head>

<body class="lr-portal">
    <x-toast-stack :restaurant="$restaurant" />

    <button type="button" class="lr-portal-install" data-lr-install hidden>
        <i class="bi bi-download"></i> <span>{{ $installLabel }}</span>
    </button>

    <main class="lr-portal__main">
        {{ $slot }}
    </main>

    <footer class="lr-portal-brand">
        @if ($showBrand)
            <span>{{ __('portal.powered_by') }}</span>
            <a href="https://leo-systems-py.com" target="_blank" rel="noopener noreferrer">
                Leo Systems <i class="bi bi-box-arrow-up-right"></i>
            </a>
        @endif
    </footer>
</body>

</html>
