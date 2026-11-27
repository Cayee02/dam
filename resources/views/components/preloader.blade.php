@props(['restaurant' => null])

<div class="lr-preloader" data-lr-preloader role="status" aria-live="polite">
    <div class="lr-preloader__card">
        <div class="lr-preloader__mark">
            @if ($restaurant?->logoUrl())
                <img src="{{ $restaurant->logoUrl() }}" alt="{{ $restaurant->commercial_name }}">
            @else
                {{ $restaurant?->initials() ?? 'LR' }}
            @endif
        </div>

        <div class="lr-preloader__pot">
            <span class="lr-preloader__steam lr-preloader__steam--1"></span>
            <span class="lr-preloader__steam lr-preloader__steam--2"></span>
            <span class="lr-preloader__steam lr-preloader__steam--3"></span>
            <span class="lr-preloader__bowl"><i class="bi bi-fire"></i></span>
        </div>

        <h2>{{ __('common.preloader_title') }}</h2>
        <p>{{ __('common.preloader_hint') }}</p>

        <div class="lr-preloader__track"><span></span></div>
        <small>{{ __('common.preloader_skip') }}</small>
    </div>
</div>

<noscript>
    <style>
        .lr-preloader { display: none !important; }
    </style>
</noscript>
