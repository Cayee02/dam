@props(['code' => null, 'compact' => false])

@if ($code !== null && $code !== '')
    <span class="lr-menu-code {{ $compact ? 'lr-menu-code--compact' : '' }}"
        title="{{ __('catalog.fields.menu_code') }}"
        aria-label="{{ __('catalog.fields.menu_code').': '.strtoupper((string) $code) }}">#{{ strtoupper((string) $code) }}</span>
@endif
