<?php

use App\Enums\AuditEvent;
use App\Enums\Currency;
use App\Models\Product;
use App\Models\RestaurantProfile;
use App\Services\AuditLogger;
use App\Services\CurrencyService;
use App\Services\PrintPresentationService;
use App\Services\PrintTextService;
use Illuminate\Support\Facades\Gate;
use function Livewire\Volt\{computed, layout, mount, state};

layout('layouts.admin');

state(RestaurantProfile::defaultSalesPrintSettings());

mount(function () {
    $settings = RestaurantProfile::current()->salesPrintSettings();

    foreach ($settings as $key => $value) {
        $this->{$key} = $value;
    }
});

$chars = computed(function (): int {
    return match ($this->paper.'-'.$this->font_size) {
        '80-small' => 51,
        '80-medium' => 42,
        '80-large' => 34,
        '58-small' => 35,
        '58-medium' => 29,
        default => 24,
    };
});

$save = function (AuditLogger $audit): void {
    Gate::authorize('manage-settings');

    $this->validate([
        'paper' => ['required', 'in:80,58'],
        'copies' => ['required', 'integer', 'min:1', 'max:3'],
        'font_size' => ['required', 'in:small,medium,large'],
        'intensity' => ['required', 'in:normal,high,max'],
        'bilingual' => ['boolean'],
        'espos_utf8' => ['boolean'],
        'footer_message' => ['nullable', 'string', 'max:300'],
        'return_policy' => ['nullable', 'string', 'max:500'],
    ]);

    $profile = RestaurantProfile::current();
    $old = $profile->salesPrintSettings();

    $settings = [
        'paper' => $this->paper,
        'copies' => (int) $this->copies,
        'font_size' => $this->font_size,
        'intensity' => $this->intensity,
        'logo' => (bool) $this->logo,
        'address' => (bool) $this->address,
        'phone' => (bool) $this->phone,
        'barcode' => (bool) $this->barcode,
        'sku' => (bool) $this->sku,
        'tax_breakdown' => (bool) $this->tax_breakdown,
        'currency_equivalents' => (bool) $this->currency_equivalents,
        'daily_rates' => (bool) $this->daily_rates,
        'cashier' => (bool) $this->cashier,
        'seller' => (bool) $this->seller,
        'bilingual' => (bool) $this->bilingual,
        'espos_utf8' => (bool) $this->espos_utf8,
        // SIFEN sigue deshabilitado hasta homologación DNIT y validación profesional.
        'fiscal_qr' => false,
        'auto_print' => (bool) $this->auto_print,
        'footer_message' => $this->footer_message ?: null,
        'return_policy' => $this->return_policy ?: null,
    ];

    $profile->update(['sales_print_settings' => $settings]);

    $audit->log(
        AuditEvent::CatalogChanged,
        $profile,
        ['sales_print_settings' => $old],
        ['sales_print_settings' => $settings],
        description: 'Sales print settings updated',
    );

    $this->dispatch('toast', message: __('sales_print.saved'), type: 'success');
};

?>

<div>
    <div class="lr-page-header">
        <div>
            <span class="lr-eyebrow">{{ __('navigation.settings') }}</span>
            <h2>{{ __('sales_print.title') }}</h2>
            <p>{{ __('sales_print.subtitle') }}</p>
        </div>
        <div class="lr-inline">
            <span class="lr-badge lr-badge--active"><i class="bi bi-printer"></i> {{ __('sales_print.printer') }}</span>
            <a href="{{ route('settings.printers') }}" class="btn btn-soft btn-lg">
                <i class="bi bi-hdd-network"></i> {{ __('navigation.printers') }}
            </a>
        </div>
    </div>

    <p class="lr-text-small lr-text-muted mb-4">{{ __('sales_print.printer_hint') }}</p>

    <div class="lr-print-layout">
        <div class="lr-print-config">
            <section class="lr-card mb-4">
                <div class="lr-card__header">
                    <div>
                        <h3><i class="bi bi-scroll"></i> {{ __('sales_print.paper') }}</h3>
                        <p>{{ __('sales_print.paper_hint') }}</p>
                    </div>
                </div>
                <div class="lr-card__body">
                    <div class="lr-print-grid">
                        @foreach (['80' => ['label' => __('sales_print.paper_80'), 'hint' => __('sales_print.paper_80_hint')], '58' => ['label' => __('sales_print.paper_58'), 'hint' => __('sales_print.paper_58_hint')]] as $value => $option)
                            <button type="button" wire:click="$set('paper', '{{ $value }}')"
                                class="lr-print-choice {{ (string) $paper === $value ? 'is-active' : '' }}">
                                <span class="lr-print-choice__paper lr-print-choice__paper--{{ $value }}"></span>
                                <span class="lr-print-choice__label">{{ $option['label'] }}</span>
                                <span class="lr-print-choice__hint">{{ $option['hint'] }}</span>
                            </button>
                        @endforeach
                        <div class="lr-print-choice lr-print-choice--plain">
                            <span class="lr-print-choice__label">{{ __('sales_print.copies') }}</span>
                            <input type="number" min="1" max="3" wire:model.live="copies" class="form-control" aria-label="{{ __('sales_print.copies') }}">
                            <span class="lr-print-choice__hint">{{ __('sales_print.copies_hint') }}</span>
                        </div>
                    </div>
                </div>
            </section>

            <section class="lr-card mb-4">
                <div class="lr-card__header">
                    <div>
                        <h3><i class="bi bi-eye"></i> {{ __('sales_print.legibility') }}</h3>
                        <p>{{ __('sales_print.legibility_hint') }}</p>
                    </div>
                </div>
                <div class="lr-card__body">
                    <p class="lr-print-group-label">{{ __('sales_print.font_size') }}</p>
                    <div class="lr-print-grid">
                        @foreach (['small' => 'font_small', 'medium' => 'font_medium', 'large' => 'font_large'] as $value => $label)
                            <button type="button" wire:click="$set('font_size', '{{ $value }}')"
                                class="lr-print-choice {{ $font_size === $value ? 'is-active' : '' }}">
                                <span class="lr-print-sample lr-print-sample--{{ $value }}">Gs. 42.000</span>
                                <span class="lr-print-choice__label">{{ __('sales_print.'.$label) }}</span>
                                <span class="lr-print-choice__hint">{{ __('sales_print.'.$label.'_hint') }}</span>
                            </button>
                        @endforeach
                    </div>

                    <p class="lr-print-group-label mt-4">{{ __('sales_print.intensity') }}</p>
                    <div class="lr-print-grid">
                        @foreach (['normal' => 'intensity_normal', 'high' => 'intensity_high', 'max' => 'intensity_max'] as $value => $label)
                            <button type="button" wire:click="$set('intensity', '{{ $value }}')"
                                class="lr-print-choice {{ $intensity === $value ? 'is-active' : '' }}">
                                <span class="lr-print-sample lr-print-sample--{{ $value }}">TOTAL</span>
                                <span class="lr-print-choice__label">{{ __('sales_print.'.$label) }}</span>
                                <span class="lr-print-choice__hint">{{ __('sales_print.'.$label.'_hint') }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>
            </section>

            <section class="lr-card mb-4">
                <div class="lr-card__header">
                    <div>
                        <h3><i class="bi bi-list-check"></i> {{ __('sales_print.content') }}</h3>
                        <p>{{ __('sales_print.content_hint') }}</p>
                    </div>
                </div>
                <div class="lr-card__body">
                    @foreach ([
                        __('sales_print.group_header') => ['logo', 'address', 'phone'],
                        __('sales_print.group_products') => ['barcode', 'sku', 'tax_breakdown'],
                        __('sales_print.group_payments') => ['currency_equivalents', 'daily_rates'],
                        __('sales_print.group_staff') => ['cashier', 'seller'],
                        __('sales_print.group_language') => ['bilingual', 'espos_utf8'],
                    ] as $group => $keys)
                        <p class="lr-print-group-label">{{ $group }}</p>
                        <div class="lr-toggle-grid">
                            @foreach ($keys as $key)
                                <label class="lr-toggle-row">
                                    <span>{{ __('sales_print.'.$key) }}</span>
                                    <input type="checkbox" wire:model.live="{{ $key }}">
                                    <span class="lr-toggle-switch"></span>
                                </label>
                            @endforeach
                        </div>
                    @endforeach

                    <label class="lr-toggle-row is-locked">
                        <span>
                            <i class="bi bi-lock"></i> {{ __('sales_print.fiscal_qr') }}
                            <small>{{ __('sales_print.fiscal_qr_hint') }}</small>
                        </span>
                        <input type="checkbox" disabled>
                        <span class="lr-toggle-switch"></span>
                    </label>
                </div>
            </section>

            <section class="lr-card mb-4">
                <div class="lr-card__header">
                    <div>
                        <h3><i class="bi bi-chat-left-text"></i> {{ __('sales_print.behavior') }}</h3>
                        <p>{{ __('sales_print.behavior_hint') }}</p>
                    </div>
                </div>
                <div class="lr-card__body">
                    <label class="lr-toggle-row">
                        <span>
                            {{ __('sales_print.auto_print') }}
                            <small>{{ __('sales_print.auto_print_hint') }}</small>
                        </span>
                        <input type="checkbox" wire:model.live="auto_print">
                        <span class="lr-toggle-switch"></span>
                    </label>

                    <div class="lr-print-grid mt-4">
                        <div>
                            <label class="form-label" for="footer-message">{{ __('sales_print.footer_message') }} <span class="lr-counter">{{ strlen((string) $footer_message) }}/300</span></label>
                            <textarea id="footer-message" rows="2" maxlength="300" wire:model.live="footer_message" class="form-control">{{ $footer_message }}</textarea>
                        </div>
                        <div>
                            <label class="form-label" for="return-policy">{{ __('sales_print.return_policy') }} <span class="lr-counter">{{ strlen((string) $return_policy) }}/500</span></label>
                            <textarea id="return-policy" rows="2" maxlength="500" wire:model.live="return_policy" class="form-control">{{ $return_policy }}</textarea>
                        </div>
                    </div>
                </div>
            </section>

            <div class="d-flex justify-content-end">
                <button type="button" class="btn btn-primary btn-lg" wire:click="save" wire:loading.attr="disabled">
                    <i class="bi bi-check2-circle"></i> {{ __('sales_print.save') }}
                </button>
            </div>
        </div>

        @php
            $presenter = app(PrintPresentationService::class);
            $labelText = app(PrintTextService::class);
            $previewSettings = [
                'paper' => $paper,
                'font_size' => $font_size,
                'intensity' => $intensity,
                'copies' => $copies,
                'bilingual' => $bilingual,
            ];
            $previewFont = $presenter->fontPx($previewSettings);
            $previewWeight = $presenter->weight($previewSettings);
            $profile = RestaurantProfile::current();
            $samples = Product::query()
                ->with('translations')
                ->where('is_available', true)
                ->orderBy('sort_order')
                ->limit(2)
                ->get();
            $sampleNames = $samples
                ->map(fn (Product $product): string => $labelText->combine(
                    $product->translate('name', 'es'),
                    $product->translate('name', 'ko'),
                ))
                ->values()
                ->all();
            $sampleNames = array_pad($sampleNames, 2, 'Bibimbap / 비빔밥');
            $previewRates = [];

            if ($daily_rates) {
                $currencyService = app(CurrencyService::class);

                foreach ([Currency::USD, Currency::BRL] as $currency) {
                    try {
                        $previewRates[] = [
                            'label' => $currency->value.' → '.$profile->base_currency->value,
                            'value' => $currency->format($currencyService->rate($currency, $profile->base_currency), app()->getLocale()),
                        ];
                    } catch (\RuntimeException $exception) {
                        // Sin tasa cargada no se muestra la cotización.
                    }
                }
            }
        @endphp

        <aside class="lr-print-preview">
            <div class="lr-print-preview__head">
                <div>
                    <h3><i class="bi bi-image"></i> {{ __('sales_print.preview') }}</h3>
                    <p>{{ __('sales_print.preview_label', ['paper' => $paper, 'copies' => $copies, 'chars' => $this->chars]) }}</p>
                    <p class="lr-text-small lr-text-muted mb-0">
                        {{ __('sales_print.applies_to') }}:
                        {{ __('sales_print.apply_receipt') }} ·
                        {{ __('sales_print.apply_precheck') }} ·
                        {{ __('sales_print.apply_kitchen') }}
                    </p>
                    <p class="lr-text-small lr-text-muted mb-0">{{ __('sales_print.station_paper_hint') }}</p>
                </div>
                @if ($auto_print)
                    <span class="lr-badge lr-badge--active"><i class="bi bi-lightning-charge"></i> {{ __('sales_print.auto') }}</span>
                @endif
            </div>

            <div class="lr-print-paper" style="--ticket-width: {{ $paper === '80' ? 300 : 220 }}px; --ticket-font: {{ $previewFont }}px; --ticket-weight: {{ $previewWeight }};">
                @for ($copy = 1; $copy <= (int) $copies; $copy++)
                    <div class="lr-ticket">
                        <div class="lr-ticket__brand">
                            @if ($logo)
                                <div class="lr-ticket__logo"><i class="bi bi-shop"></i></div>
                            @endif
                            <strong>{{ $profile->commercial_name }}</strong>
                            @if ($address && $profile->address)
                                <span>{{ $profile->address }}</span>
                            @endif
                            @if ($phone && $profile->phone)
                                <span>{{ $profile->phone }}</span>
                            @endif
                            <span class="lr-ticket__banner">{{ $labelText->label('sales_print.internal') }}</span>
                        </div>

                        <div class="lr-ticket__row"><span>{{ $labelText->label('sales_print.ticket') }}</span><b>V-260823-XK4M2N</b></div>
                        <div class="lr-ticket__row"><span>{{ $labelText->label('sales_print.date') }}</span><b>{{ now()->translatedFormat('d/m H:i') }}</b></div>

                        <div class="lr-ticket__items">
                            @foreach ($sampleNames as $index => $sampleName)
                                <div class="lr-ticket__item">
                                    <strong>{{ $sampleName }}</strong>
                                    @if ($sku)<span>P-{{ $samples[$index]->id ?? 1 }}</span>@endif
                                    <span>{{ $index === 0 ? '2' : '1' }} x {{ $index === 0 ? '12.000' : '18.000' }}</span>
                                </div>
                            @endforeach
                        </div>

                        <div class="lr-ticket__rule"></div>
                        <div class="lr-ticket__row"><span>{{ $labelText->label('sales_print.subtotal') }}</span><b>Gs. 42.000</b></div>
                        @if ($tax_breakdown)
                            <div class="lr-ticket__row"><span>{{ $labelText->label('sales_print.tax_included') }}</span><b>Gs. 3.818</b></div>
                        @endif
                        <div class="lr-ticket__row lr-ticket__row--total"><span>{{ $labelText->label('sales_print.total') }}</span><b>Gs. 42.000</b></div>

                        <div class="lr-ticket__rule"></div>
                        <div class="lr-ticket__row"><span>{{ $labelText->label('sales_print.cash') }} Gs.</span><b>Gs. 50.000</b></div>
                        <div class="lr-ticket__row"><span>{{ $labelText->label('sales_print.change') }} Gs.</span><b>Gs. 8.000</b></div>
                        @if ($currency_equivalents)
                            <div class="lr-ticket__row lr-ticket__row--muted"><span></span><b>= US$ 5.38</b></div>
                            <div class="lr-ticket__row lr-ticket__row--muted"><span></span><b>= R$ 26.25</b></div>
                        @endif
                        @foreach ($previewRates as $rate)
                            <div class="lr-ticket__row lr-ticket__row--muted"><span>{{ $rate['label'] }}</span><b>{{ $rate['value'] }}</b></div>
                        @endforeach
                        @if ($cashier)<div class="lr-ticket__row lr-ticket__row--muted"><span>{{ $labelText->label('sales_print.cashier') }}</span><b>María C.</b></div>@endif
                        @if ($seller)<div class="lr-ticket__row lr-ticket__row--muted"><span>{{ $labelText->label('sales_print.seller') }}</span><b>Mozo 2</b></div>@endif

                        @if ($barcode)
                            <div class="lr-ticket__barcode" aria-hidden="true"></div>
                        @endif

                        <div class="lr-ticket__footer">
                            @if ($footer_message)<p>{{ $footer_message }}</p>@endif
                            @if ($return_policy)<p>{{ $return_policy }}</p>@endif
                        </div>
                    </div>
                @endfor
            </div>

            <p class="lr-print-preview__hint"><i class="bi bi-lightning-charge"></i> {{ __('sales_print.preview_hint') }}</p>
        </aside>
    </div>
</div>
