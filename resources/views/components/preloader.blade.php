@props(['restaurant' => null])

<div class="lr-preloader" data-lr-preloader data-duration="700" role="status" aria-live="polite">
    <div class="lr-preloader__card">
        <div class="lr-preloader__mark">
            @if ($restaurant?->logoUrl())
                <img src="{{ $restaurant->logoUrl() }}" alt="{{ $restaurant->commercial_name }}">
            @else
                {{ $restaurant?->initials() ?? 'LR' }}
            @endif
        </div>
        <span class="lr-preloader__name">{{ $restaurant?->commercial_name ?? 'Leo Restaurant' }}</span>
        <span class="lr-preloader__bar"><i></i></span>
    </div>
</div>

<noscript>
    <style>
        .lr-preloader { display: none !important; }
    </style>
</noscript>
