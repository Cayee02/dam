@props(['restaurant' => null])

@php
    $enabled = $restaurant?->toast_enabled ?? true;
    $position = $restaurant?->toast_position ?? 'top-right';
    $duration = $restaurant?->toast_duration ?? 4000;

    $initialToasts = [];

    foreach (['status', 'success', 'error', 'warning'] as $key) {
        if (session($key) && is_string(session($key))) {
            $type = match ($key) {
                'error' => 'danger',
                default => $key,
            };
            $initialToasts[] = ['message' => session($key), 'type' => $type];
        }
    }
@endphp

<div id="lr-toast-stack" class="lr-toast-stack lr-toast-stack--{{ $position }}"
    data-duration="{{ $duration }}" data-enabled="{{ $enabled ? '1' : '0' }}" aria-live="polite">
</div>

@if ($initialToasts !== [])
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            @foreach ($initialToasts as $toast)
                window.lrToast?.(@json($toast['message']), @json($toast['type']));
            @endforeach
        });
    </script>
@endif
