@props([
    'message' => null,
    'type' => 'success',
])

@if ($message)
    @php
        $class = match ($type) {
            'danger' => 'lr-alert--danger',
            'warning' => 'lr-alert--warning',
            'info' => 'lr-alert--info',
            default => '',
        };
        $icon = match ($type) {
            'danger' => 'bi-x-circle-fill',
            'warning' => 'bi-exclamation-triangle-fill',
            'info' => 'bi-info-circle-fill',
            default => 'bi-check-circle-fill',
        };
    @endphp

    <div class="lr-alert {{ $class }} mb-3" role="alert">
        <i class="bi {{ $icon }} mt-1"></i>
        <span>{{ $message }}</span>
    </div>
@endif
