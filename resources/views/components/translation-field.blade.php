@props([
    'property' => '',
    'locale' => 'es',
    'label' => '',
    'type' => 'text',
    'rows' => 3,
    'required' => false,
])

@php
    $id = str_replace('.', '-', $property).'-'.$locale;
    $errorKey = $property.'.'.$locale;
@endphp

<div>
    <label class="form-label" for="{{ $id }}">
        {{ $label }}
        <span class="lr-text-muted">({{ strtoupper($locale) }})</span>
        @if ($required)
            <span class="text-danger">*</span>
        @endif
    </label>

    @if ($type === 'textarea')
        <textarea id="{{ $id }}" wire:model="{{ $property }}.{{ $locale }}" rows="{{ $rows }}"
            class="form-control @error($errorKey) is-invalid @enderror"></textarea>
    @else
        <input id="{{ $id }}" type="text" wire:model="{{ $property }}.{{ $locale }}"
            class="form-control @error($errorKey) is-invalid @enderror">
    @endif

    @error($errorKey)
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
</div>
