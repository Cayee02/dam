<?php

use App\Enums\AuditEvent;
use App\Enums\ChargeType;
use App\Enums\Currency;
use App\Models\RestaurantProfile;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use function Livewire\Volt\{layout, state, usesFileUploads, with};

layout('layouts.admin');

usesFileUploads();

with(fn (): array => ['profile' => RestaurantProfile::current()]);

$profile = fn (): RestaurantProfile => RestaurantProfile::current();

state([
    'commercial_name' => fn () => $profile()->commercial_name,
    'tagline' => fn () => $profile()->tagline,
    'legal_name' => fn () => $profile()->legal_name,
    'tax_id' => fn () => $profile()->tax_id,
    'phone' => fn () => $profile()->phone,
    'email' => fn () => $profile()->email,
    'address' => fn () => $profile()->address,
    'city' => fn () => $profile()->city,
    'country' => fn () => $profile()->country,
    'primary_color' => fn () => $profile()->primary_color,
    'secondary_color' => fn () => $profile()->secondary_color,
    'accent_color' => fn () => $profile()->accent_color,
    'base_currency' => fn () => $profile()->base_currency->value,
    'default_locale' => fn () => $profile()->default_locale,
    'timezone' => fn () => $profile()->timezone,
    'inventory_enabled' => fn () => $profile()->inventory_enabled,
    'toast_enabled' => fn () => $profile()->toast_enabled,
    'toast_position' => fn () => $profile()->toast_position,
    'toast_duration' => fn () => $profile()->toast_duration,
    'service_charge_enabled' => fn () => $profile()->serviceChargeSettings()['enabled'],
    'service_charge_type' => fn () => $profile()->serviceChargeSettings()['type'],
    'service_charge_value' => fn () => $profile()->serviceChargeSettings()['value'],
    'service_charge_label' => fn () => $profile()->serviceChargeSettings()['label'],
    'logo' => null,
    'remove_logo' => false,
    'menu_pdf' => null,
]);

$save = function (AuditLogger $audit) use ($profile) {
    $currencyValues = implode(',', array_column(Currency::cases(), 'value'));
    $localeValues = implode(',', array_keys(config('restaurant.locales', [])));
    $mimes = implode(',', config('restaurant.uploads.logo_mimes', []));

    $validated = $this->validate([
        'commercial_name' => ['required', 'string', 'max:100'],
        'tagline' => ['nullable', 'string', 'max:150'],
        'legal_name' => ['nullable', 'string', 'max:150'],
        'tax_id' => ['nullable', 'string', 'max:40'],
        'phone' => ['nullable', 'string', 'max:40'],
        'email' => ['nullable', 'email', 'max:150'],
        'address' => ['nullable', 'string', 'max:255'],
        'city' => ['nullable', 'string', 'max:100'],
        'country' => ['nullable', 'string', 'max:100'],
        'primary_color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        'secondary_color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        'accent_color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        'base_currency' => ['required', 'in:'.$currencyValues],
        'default_locale' => ['required', 'in:'.$localeValues],
        'timezone' => ['required', 'timezone'],
        'inventory_enabled' => ['boolean'],
        'toast_enabled' => ['boolean'],
        'toast_position' => ['required', 'in:top-right,top-left,bottom-right,bottom-left'],
        'toast_duration' => ['required', 'integer', 'min:1500', 'max:12000'],
        'service_charge_enabled' => ['boolean'],
        'service_charge_type' => ['required_if:service_charge_enabled,true', 'in:'.implode(',', array_column(ChargeType::cases(), 'value'))],
        'service_charge_value' => [
            'required_if:service_charge_enabled,true',
            'numeric',
            'min:0.01',
            function (string $attribute, mixed $value, \Closure $fail): void {
                if ($this->service_charge_type === ChargeType::Percentage->value && (float) $value > 100) {
                    $fail(__('settings.service_charge.percentage_max'));
                }
            },
        ],
        'service_charge_label' => ['required_if:service_charge_enabled,true', 'string', 'max:60'],
        'logo' => ['nullable', 'image', 'mimes:'.$mimes, 'max:'.config('restaurant.uploads.logo_max_kb', 2048)],
        'menu_pdf' => ['nullable', 'file', 'mimes:pdf', 'max:'.config('restaurant.menu_pdf.max_kb', 102400)],
    ], [], [
        'commercial_name' => __('common.commercial_name'),
        'tax_id' => __('common.tax_id'),
        'primary_color' => __('common.primary_color'),
        'base_currency' => __('common.currency'),
        'default_locale' => __('common.locale'),
        'timezone' => __('common.timezone'),
        'logo' => __('common.logo'),
        'menu_pdf' => __('settings.menu_pdf'),
    ]);

    $current = $profile();

    $oldValues = [
        'commercial_name' => $current->commercial_name,
        'tagline' => $current->tagline,
        'legal_name' => $current->legal_name,
        'tax_id' => $current->tax_id,
        'phone' => $current->phone,
        'email' => $current->email,
        'address' => $current->address,
        'city' => $current->city,
        'country' => $current->country,
        'primary_color' => $current->primary_color,
        'secondary_color' => $current->secondary_color,
        'accent_color' => $current->accent_color,
        'base_currency' => $current->base_currency->value,
        'default_locale' => $current->default_locale,
        'timezone' => $current->timezone,
        'inventory_enabled' => $current->inventory_enabled,
        'toast_enabled' => $current->toast_enabled,
        'toast_position' => $current->toast_position,
        'toast_duration' => $current->toast_duration,
        'logo_path' => $current->logo_path,
        'service_charge_settings' => $current->serviceChargeSettings(),
    ];

    $logoPath = $current->logo_path;

    if ($this->logo) {
        $newPath = $this->logo->store('branding', 'public');

        if ($logoPath && Storage::disk('public')->exists($logoPath)) {
            Storage::disk('public')->delete($logoPath);
        }

        $logoPath = $newPath;
    } elseif ($this->remove_logo && $logoPath) {
        Storage::disk('public')->delete($logoPath);
        $logoPath = null;
    }

    if ($this->menu_pdf) {
        $relativePath = config('restaurant.menu_pdf.path', 'menus/menu.pdf');
        $targetDir = dirname(public_path($relativePath));

        if (! is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        Storage::disk('menu_pdf')->putFileAs('', $this->menu_pdf, basename($relativePath));

        $audit->log(
            AuditEvent::SettingsUpdated,
            $current,
            description: 'Menu PDF replaced',
        );
    }

    $newValues = [
        'commercial_name' => $validated['commercial_name'],
        'tagline' => $validated['tagline'] ?? null,
        'legal_name' => $validated['legal_name'] ?? null,
        'tax_id' => $validated['tax_id'] ?? null,
        'phone' => $validated['phone'] ?? null,
        'email' => $validated['email'] ?? null,
        'address' => $validated['address'] ?? null,
        'city' => $validated['city'] ?? null,
        'country' => $validated['country'] ?? null,
        'primary_color' => $validated['primary_color'],
        'secondary_color' => $validated['secondary_color'],
        'accent_color' => $validated['accent_color'],
        'base_currency' => $validated['base_currency'],
        'default_locale' => $validated['default_locale'],
        'timezone' => $validated['timezone'],
        'inventory_enabled' => (bool) $validated['inventory_enabled'],
        'toast_enabled' => (bool) $validated['toast_enabled'],
        'toast_position' => $validated['toast_position'],
        'toast_duration' => (int) $validated['toast_duration'],
        'logo_path' => $logoPath,
        'service_charge_settings' => [
            'enabled' => (bool) $validated['service_charge_enabled'],
            'type' => $validated['service_charge_type'] ?? $current->serviceChargeSettings()['type'],
            'value' => $validated['service_charge_value'] ?? $current->serviceChargeSettings()['value'],
            'label' => $validated['service_charge_label'] ?? $current->serviceChargeSettings()['label'],
        ],
    ];

    $changes = [];
    foreach ($newValues as $key => $value) {
        if (($oldValues[$key] ?? null) !== $value) {
            $changes[$key] = $value;
        }
    }

    DB::transaction(function () use ($current, $newValues, $changes, $audit, $oldValues): void {
        $current->update($newValues);

        if ($changes !== []) {
            $audit->log(
                AuditEvent::SettingsUpdated,
                $current,
                array_intersect_key($oldValues, $changes),
                $changes,
                description: 'Restaurant profile updated',
            );
        }
    });

    $this->reset(['logo', 'remove_logo', 'menu_pdf']);

    return redirect()
        ->route('settings.edit')
        ->with('status', __('settings.saved'));
};

?>

<div>
    <div class="lr-page-header">
        <div>
            <span class="lr-eyebrow">{{ __('common.general') }}</span>
            <h2>{{ __('settings.title') }}</h2>
            <p>{{ __('settings.subtitle') }}</p>
        </div>
    </div>

    <x-flash />

    <form wire:submit="save" class="d-grid gap-3">
        <section class="lr-form-section">
            <div class="lr-form-section__header">
                <span class="lr-form-section__icon"><i class="bi bi-shop"></i></span>
                <div>
                    <h3>{{ __('settings.identity') }}</h3>
                    <p>{{ __('settings.identity_hint') }}</p>
                </div>
            </div>

            <div class="lr-form-grid">
                <div>
                    <label class="form-label" for="commercial_name">{{ __('common.commercial_name') }}</label>
                    <input id="commercial_name" type="text" wire:model="commercial_name"
                        class="form-control @error('commercial_name') is-invalid @enderror">
                    @error('commercial_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div>
                    <label class="form-label" for="tagline">{{ __('common.tagline') }}</label>
                    <input id="tagline" type="text" wire:model="tagline" class="form-control">
                </div>

                <div>
                    <label class="form-label" for="legal_name">{{ __('common.legal_name') }}</label>
                    <input id="legal_name" type="text" wire:model="legal_name" class="form-control">
                </div>

                <div>
                    <label class="form-label" for="tax_id">{{ __('common.tax_id') }}</label>
                    <input id="tax_id" type="text" wire:model="tax_id" class="form-control">
                </div>
            </div>
        </section>

        <section class="lr-form-section">
            <div class="lr-form-section__header">
                <span class="lr-form-section__icon"><i class="bi bi-telephone"></i></span>
                <div>
                    <h3>{{ __('settings.contact') }}</h3>
                    <p>{{ __('settings.contact_hint') }}</p>
                </div>
            </div>

            <div class="lr-form-grid">
                <div>
                    <label class="form-label" for="phone">{{ __('common.phone') }}</label>
                    <input id="phone" type="text" wire:model="phone" class="form-control">
                </div>
                <div>
                    <label class="form-label" for="email">{{ __('common.email') }}</label>
                    <input id="email" type="email" wire:model="email"
                        class="form-control @error('email') is-invalid @enderror">
                    @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="is-full">
                    <label class="form-label" for="address">{{ __('common.address') }}</label>
                    <input id="address" type="text" wire:model="address" class="form-control">
                </div>
                <div>
                    <label class="form-label" for="city">{{ __('common.city') }}</label>
                    <input id="city" type="text" wire:model="city" class="form-control">
                </div>
                <div>
                    <label class="form-label" for="country">{{ __('common.country') }}</label>
                    <input id="country" type="text" wire:model="country" class="form-control">
                </div>
            </div>
        </section>

        <section class="lr-form-section">
            <div class="lr-form-section__header">
                <span class="lr-form-section__icon"><i class="bi bi-palette"></i></span>
                <div>
                    <h3>{{ __('settings.branding') }}</h3>
                    <p>{{ __('settings.branding_hint') }}</p>
                </div>
            </div>

            <div class="lr-form-grid">
                <div class="is-full">
                    <label class="form-label">{{ __('common.logo') }}</label>
                    <div class="lr-logo-preview">
                        <span class="lr-logo-preview__img">
                            @if ($logo && method_exists($logo, 'temporaryUrl'))
                                <img src="{{ $logo->temporaryUrl() }}" alt="{{ __('settings.preview') }}">
                            @elseif ($profile->logoUrl())
                                <img src="{{ $profile->logoUrl() }}" alt="{{ $profile->commercial_name }}">
                            @else
                                {{ $profile->initials() }}
                            @endif
                        </span>
                        <div class="min-w-0 flex-grow-1">
                            <input class="form-control" type="file" wire:model="logo"
                                accept="{{ implode(',', array_map(fn ($m) => '.'.$m, config('restaurant.uploads.logo_mimes'))) }}">
                            <div class="form-text">{{ __('settings.logo_help') }}</div>
                            @error('logo') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror

                            @if ($profile->logoUrl() && ! $logo)
                                <div class="form-check mt-2">
                                    <input id="remove_logo" class="form-check-input" type="checkbox" wire:model="remove_logo">
                                    <label class="form-check-label" for="remove_logo">{{ __('settings.logo_remove') }}</label>
                                </div>
                            @endif
                        </div>
                    </div>
                    <div wire:loading wire:target="logo" class="lr-loading mt-2">
                        <span class="lr-spinner"></span> {{ __('common.loading') }}
                    </div>
                </div>

                @foreach ([
                    'primary_color' => __('common.primary_color'),
                    'secondary_color' => __('common.secondary_color'),
                    'accent_color' => __('common.accent_color'),
                ] as $field => $label)
                    <div>
                        <label class="form-label" for="{{ $field }}">{{ $label }}</label>
                        <div class="lr-color-input">
                            <input type="color" wire:model="{{ $field }}" aria-label="{{ $label }}">
                            <input id="{{ $field }}" type="text" wire:model="{{ $field }}"
                                class="form-control @error($field) is-invalid @enderror" maxlength="7">
                        </div>
                        @error($field) <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </div>
                @endforeach
            </div>
            <p class="form-text mt-3 mb-0">{{ __('settings.colors_hint') }}</p>
        </section>

        <section class="lr-form-section">
            <div class="lr-form-section__header">
                <span class="lr-form-section__icon"><i class="bi bi-translate"></i></span>
                <div>
                    <h3>{{ __('settings.localization') }}</h3>
                    <p>{{ __('settings.localization_hint') }}</p>
                </div>
            </div>

            <div class="lr-form-grid">
                <div>
                    <label class="form-label" for="default_locale">{{ __('common.locale') }}</label>
                    <select id="default_locale" wire:model="default_locale"
                        class="form-select @error('default_locale') is-invalid @enderror">
                        @foreach (config('restaurant.locales') as $code => $locale)
                            <option value="{{ $code }}">{{ $locale['native'] }}</option>
                        @endforeach
                    </select>
                    <div class="form-text">{{ __('settings.locale_help') }}</div>
                    @error('default_locale') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div>
                    <label class="form-label" for="base_currency">{{ __('common.currency') }}</label>
                    <select id="base_currency" wire:model="base_currency"
                        class="form-select @error('base_currency') is-invalid @enderror">
                        @foreach (Currency::options() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <div class="form-text">{{ __('settings.currency_help') }}</div>
                    @error('base_currency') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="is-full">
                    <label class="form-label" for="timezone">{{ __('common.timezone') }}</label>
                    <select id="timezone" wire:model="timezone"
                        class="form-select @error('timezone') is-invalid @enderror">
                        @foreach (config('restaurant.timezones') as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <div class="form-text">{{ __('settings.timezone_help') }}</div>
                    @error('timezone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>
        </section>

        <section class="lr-form-section">
            <div class="lr-form-section__header">
                <span class="lr-form-section__icon"><i class="bi bi-box-seam"></i></span>
                <div>
                    <h3>{{ __('navigation.inventory') }}</h3>
                    <p>{{ __('inventory.enabled_hint') }}</p>
                </div>
            </div>
            <div class="form-check form-switch mt-3">
                <input id="inventory-enabled" class="form-check-input" type="checkbox" role="switch" wire:model="inventory_enabled">
                <label class="form-check-label" for="inventory-enabled">{{ __('inventory.title') }}</label>
            </div>
            <p class="form-text mb-0">{{ __('inventory.negative_allowed') }}</p>
        </section>

        <section class="lr-form-section">
            <div class="lr-form-section__header">
                <span class="lr-form-section__icon"><i class="bi bi-bell"></i></span>
                <div>
                    <h3>{{ __('settings.toasts.title') }}</h3>
                    <p>{{ __('settings.toasts.hint') }}</p>
                </div>
            </div>
            <div class="lr-form-grid">
                <div>
                    <label class="form-label" for="toast-position">{{ __('settings.toasts.position') }}</label>
                    <select id="toast-position" wire:model="toast_position" class="form-select @error('toast_position') is-invalid @enderror">
                        <option value="top-right">{{ __('settings.toasts.top_right') }}</option>
                        <option value="top-left">{{ __('settings.toasts.top_left') }}</option>
                        <option value="bottom-right">{{ __('settings.toasts.bottom_right') }}</option>
                        <option value="bottom-left">{{ __('settings.toasts.bottom_left') }}</option>
                    </select>
                    @error('toast_position') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label class="form-label" for="toast-duration">{{ __('settings.toasts.duration') }}</label>
                    <input id="toast-duration" type="number" min="1500" max="12000" step="500" wire:model="toast_duration"
                        class="form-control @error('toast_duration') is-invalid @enderror">
                    @error('toast_duration') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label class="form-label">{{ __('settings.toasts.enabled') }}</label>
                    <div class="form-check form-switch mt-2">
                        <input id="toast-enabled" class="form-check-input" type="checkbox" role="switch" wire:model="toast_enabled">
                        <label class="form-check-label" for="toast-enabled">{{ __('settings.toasts.enabled') }}</label>
                    </div>
                </div>
            </div>
        </section>

        <section class="lr-form-section">
            <div class="lr-form-section__header">
                <span class="lr-form-section__icon"><i class="bi bi-percent"></i></span>
                <div>
                    <h3>{{ __('settings.service_charge.title') }}</h3>
                    <p>{{ __('settings.service_charge.hint') }}</p>
                </div>
            </div>
            <div class="form-check form-switch mt-3">
                <input id="service-charge-enabled" class="form-check-input" type="checkbox" role="switch" wire:model.live="service_charge_enabled">
                <label class="form-check-label" for="service-charge-enabled">{{ __('settings.service_charge.enabled') }}</label>
            </div>

            @if ($service_charge_enabled)
                <div class="lr-form-grid mt-3">
                    <div>
                        <label class="form-label" for="service-charge-label">{{ __('settings.service_charge.label') }}</label>
                        <input id="service-charge-label" type="text" wire:model="service_charge_label"
                            class="form-control @error('service_charge_label') is-invalid @enderror" maxlength="60">
                        @error('service_charge_label') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label class="form-label" for="service-charge-type">{{ __('cash.checkout.service_charge') }}</label>
                        <select id="service-charge-type" wire:model="service_charge_type"
                            class="form-select @error('service_charge_type') is-invalid @enderror">
                            @foreach (ChargeType::cases() as $type)
                                <option value="{{ $type->value }}">{{ $type->label() }}</option>
                            @endforeach
                        </select>
                        @error('service_charge_type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label class="form-label" for="service-charge-value">{{ __('cash.discount.value') }}</label>
                        <input id="service-charge-value" type="text" inputmode="decimal" wire:model="service_charge_value"
                            class="form-control @error('service_charge_value') is-invalid @enderror">
                        @error('service_charge_value') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
            @endif
        </section>

        <section class="lr-form-section">
            <div class="lr-form-section__header">
                <span class="lr-form-section__icon"><i class="bi bi-file-earmark-pdf"></i></span>
                <div>
                    <h3>{{ __('settings.menu_pdf') }}</h3>
                    <p>{{ __('settings.menu_pdf_hint') }}</p>
                </div>
            </div>
            <div class="lr-form-grid">
                <div class="is-full">
                    <label class="form-label" for="menu_pdf">{{ __('settings.menu_pdf_upload') }}</label>
                    <input id="menu_pdf" type="file" accept="application/pdf,.pdf" wire:model="menu_pdf"
                        class="form-control @error('menu_pdf') is-invalid @enderror">
                    <div class="form-text">{{ __('settings.menu_pdf_help') }}</div>
                    @error('menu_pdf') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    <div wire:loading wire:target="menu_pdf" class="lr-loading mt-2">
                        <span class="lr-spinner"></span> {{ __('common.loading') }}
                    </div>
                    @if ($profile->menuPdfExists())
                        <div class="lr-inline mt-3">
                            <a href="{{ $profile->menuPdfUrl() }}" target="_blank" rel="noopener noreferrer" class="btn btn-soft">
                                <i class="bi bi-eye"></i> {{ __('settings.menu_pdf_open') }}
                            </a>
                            <span class="lr-text-small lr-text-muted">
                                <i class="bi bi-check2-circle"></i> {{ __('settings.menu_pdf_installed') }}
                            </span>
                        </div>
                    @endif
                </div>
            </div>
        </section>

        <div class="lr-sticky-actions">
            <span class="lr-text-small lr-text-muted">
                <i class="bi bi-shield-check"></i> {{ __('settings.audit_hint') }}
            </span>
            <button type="submit" class="btn btn-primary btn-lg" wire:loading.attr="disabled">
                <span wire:loading.remove><i class="bi bi-check2"></i> {{ __('common.save') }}</span>
                <span wire:loading>{{ __('common.saving') }}</span>
            </button>
        </div>
    </form>
</div>
