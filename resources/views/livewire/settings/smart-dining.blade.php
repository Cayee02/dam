<?php

use App\Enums\AuditEvent;
use App\Models\RestaurantProfile;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use function Livewire\Volt\{layout, mount, state, usesFileUploads, with};

layout('layouts.admin');

usesFileUploads();

with(fn (): array => ['restaurant' => RestaurantProfile::current()]);

state(array_merge(RestaurantProfile::defaultSmartDiningSettings(), ['cover' => null]));

mount(function (): void {
    foreach (RestaurantProfile::current()->smartDiningSettings() as $key => $value) {
        $this->{$key} = $value;
    }
});

$save = function (AuditLogger $audit): void {
    Gate::authorize('manage-settings');

    $mimes = implode(',', config('restaurant.uploads.logo_mimes', []));

    $this->validate([
        'order_modality' => ['required', 'in:confirmation,direct'],
        'welcome_message' => ['nullable', 'string', 'max:500'],
        'cover' => ['nullable', 'image', 'mimes:'.$mimes, 'max:'.config('restaurant.uploads.logo_max_kb', 2048)],
    ]);

    $profile = RestaurantProfile::current();
    $old = $profile->smartDiningSettings();
    $coverPath = $old['cover_path'] ?? null;

    if ($this->cover) {
        $coverPath = $this->cover->store('covers', 'public');

        if ($old['cover_path'] && $old['cover_path'] !== $coverPath) {
            Storage::disk('public')->delete($old['cover_path']);
        }
    }

    $settings = [
        'portal_enabled' => (bool) $this->portal_enabled,
        'digital_orders_enabled' => (bool) $this->digital_orders_enabled,
        'order_modality' => $this->order_modality,
        'waiter_requests_enabled' => (bool) $this->waiter_requests_enabled,
        'bill_requests_enabled' => (bool) $this->bill_requests_enabled,
        'welcome_message' => $this->welcome_message ?: null,
        'cover_path' => $coverPath,
        'brand_enabled' => (bool) $this->brand_enabled,
    ];

    $profile->update(['smart_dining_settings' => $settings]);
    $this->cover = null;

    $audit->log(
        AuditEvent::SettingsUpdated,
        $profile,
        ['smart_dining_settings' => $old],
        ['smart_dining_settings' => $settings],
        description: 'Smart Dining settings updated',
    );

    $this->dispatch('toast', message: __('smart_dining.settings.saved'), type: 'success');
};

$removeCover = function (AuditLogger $audit): void {
    Gate::authorize('manage-settings');

    $profile = RestaurantProfile::current();
    $old = $profile->smartDiningSettings();
    $settings = $old;
    $settings['cover_path'] = null;

    if ($old['cover_path']) {
        Storage::disk('public')->delete($old['cover_path']);
    }

    $profile->update(['smart_dining_settings' => $settings]);
    $this->cover_path = null;

    $audit->log(
        AuditEvent::SettingsUpdated,
        $profile,
        ['smart_dining_settings' => $old],
        ['smart_dining_settings' => $settings],
        description: 'Smart Dining cover removed',
    );

    $this->dispatch('toast', message: __('smart_dining.settings.cover_removed'), type: 'success');
};

?>

<div class="d-grid gap-4">
    <div class="lr-page-header">
        <div>
            <span class="lr-eyebrow">{{ __('navigation.settings') }}</span>
            <h2>{{ __('smart_dining.settings.title') }}</h2>
            <p>{{ __('smart_dining.settings.subtitle') }}</p>
        </div>
        <a href="{{ route('dining.qr.index') }}" class="btn btn-soft btn-lg">
            <i class="bi bi-qr-code"></i> {{ __('smart_dining.qr.title') }}
        </a>
    </div>

    <div class="lr-smart-settings-layout">
        <section class="lr-card">
            <div class="lr-card__header">
                <h3><i class="bi bi-toggles"></i> {{ __('smart_dining.settings.features') }}</h3>
            </div>
            <div class="lr-card__body">
                <div class="lr-smart-toggle-list">
                    <label class="lr-smart-toggle">
                        <input type="checkbox" wire:model="portal_enabled">
                        <span class="lr-smart-toggle__switch"></span>
                        <span class="lr-smart-toggle__text">
                            <strong>{{ __('smart_dining.settings.portal_enabled') }}</strong>
                            <small>{{ __('smart_dining.settings.portal_enabled_hint') }}</small>
                        </span>
                    </label>
                    <label class="lr-smart-toggle">
                        <input type="checkbox" wire:model="digital_orders_enabled">
                        <span class="lr-smart-toggle__switch"></span>
                        <span class="lr-smart-toggle__text">
                            <strong>{{ __('smart_dining.settings.digital_orders_enabled') }}</strong>
                            <small>{{ __('smart_dining.settings.digital_orders_enabled_hint') }}</small>
                        </span>
                    </label>
                    <label class="lr-smart-toggle">
                        <input type="checkbox" wire:model="waiter_requests_enabled">
                        <span class="lr-smart-toggle__switch"></span>
                        <span class="lr-smart-toggle__text">
                            <strong>{{ __('smart_dining.settings.waiter_requests_enabled') }}</strong>
                            <small>{{ __('smart_dining.settings.waiter_requests_enabled_hint') }}</small>
                        </span>
                    </label>
                    <label class="lr-smart-toggle">
                        <input type="checkbox" wire:model="bill_requests_enabled">
                        <span class="lr-smart-toggle__switch"></span>
                        <span class="lr-smart-toggle__text">
                            <strong>{{ __('smart_dining.settings.bill_requests_enabled') }}</strong>
                            <small>{{ __('smart_dining.settings.bill_requests_enabled_hint') }}</small>
                        </span>
                    </label>
                    <label class="lr-smart-toggle">
                        <input type="checkbox" wire:model="brand_enabled">
                        <span class="lr-smart-toggle__switch"></span>
                        <span class="lr-smart-toggle__text">
                            <strong>{{ __('smart_dining.settings.brand_enabled') }}</strong>
                            <small>{{ __('smart_dining.settings.brand_enabled_hint') }}</small>
                        </span>
                    </label>
                </div>
            </div>
        </section>

        <section class="lr-card">
            <div class="lr-card__header">
                <h3><i class="bi bi-person-badge"></i> {{ __('smart_dining.settings.modality') }}</h3>
            </div>
            <div class="lr-card__body">
                <p class="lr-text-small lr-text-muted mb-3">{{ __('smart_dining.settings.modality_hint') }}</p>
                <div class="lr-smart-modalities">
                    <button type="button" wire:click="$set('order_modality', 'confirmation')"
                        class="lr-smart-modality {{ $order_modality === 'confirmation' ? 'is-active' : '' }}">
                        <i class="bi bi-hand-thumbs-up"></i>
                        <strong>{{ __('smart_dining.settings.modality_confirmation') }}</strong>
                        <small>{{ __('smart_dining.settings.modality_confirmation_hint') }}</small>
                    </button>
                    <button type="button" wire:click="$set('order_modality', 'direct')"
                        class="lr-smart-modality {{ $order_modality === 'direct' ? 'is-active' : '' }}">
                        <i class="bi bi-lightning-charge"></i>
                        <strong>{{ __('smart_dining.settings.modality_direct') }}</strong>
                        <small>{{ __('smart_dining.settings.modality_direct_hint') }}</small>
                    </button>
                </div>

                <div class="mt-4">
                    <label class="form-label" for="welcome_message">{{ __('smart_dining.settings.welcome_message') }}</label>
                    <textarea id="welcome_message" wire:model="welcome_message" rows="3" maxlength="500"
                        class="form-control @error('welcome_message') is-invalid @enderror"
                        placeholder="{{ __('smart_dining.settings.welcome_message_hint') }}"></textarea>
                    @error('welcome_message') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="mt-3">
                    <label class="form-label" for="cover">{{ __('smart_dining.settings.cover') }}</label>
                    <input type="file" id="cover" wire:model="cover" accept="image/*"
                        class="form-control @error('cover') is-invalid @enderror">
                    <small class="lr-text-muted">{{ __('smart_dining.settings.cover_hint') }}</small>
                    @error('cover') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    @if ($cover_path)
                        <div class="lr-smart-cover-preview">
                            <img src="{{ $restaurant->coverUrl() }}" alt="{{ __('smart_dining.settings.cover') }}">
                            <button type="button" class="btn btn-soft" wire:click="removeCover"
                                wire:confirm="{{ __('smart_dining.settings.cover_remove_confirm') }}">
                                <i class="bi bi-trash"></i> {{ __('smart_dining.settings.cover_remove') }}
                            </button>
                        </div>
                    @endif
                </div>
            </div>
        </section>
    </div>

    <div class="lr-inline lr-inline--end">
        <button type="button" class="btn btn-primary btn-lg" wire:click="save" wire:loading.attr="disabled">
            <i class="bi bi-check2-circle"></i> {{ __('common.save') }}
        </button>
    </div>
</div>
