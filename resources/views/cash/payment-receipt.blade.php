@php
    use App\Services\PrintTextService;
    use Brick\Math\BigDecimal;
    use Brick\Math\RoundingMode;

    $labels = app(PrintTextService::class);
    $order = $payment->order;
    $items = $order->items->filter(fn ($item) => ! $item->status->isCancelled());
    $subtotal = $order->subtotal();
    $tax = BigDecimal::of($subtotal)
        ->minus(BigDecimal::of($subtotal)->dividedBy('1.1', 4, RoundingMode::HalfUp))
        ->toScale(4, RoundingMode::HalfUp)
        ->__toString();
    $locale = app()->getLocale();
@endphp

<x-print.document :settings="$settings" :title="__('cash.receipt.title').' · #'.$payment->id">
    <x-slot:styles>
        .banner { padding: 5px; border: 2px solid #14110d; font-weight: 800; letter-spacing: .06em; font-size: .85em; }
        .header { margin-bottom: 10px; }
        .name { font-size: 1.35em; font-weight: 800; text-transform: uppercase; }
        .logo { max-width: 42px; max-height: 42px; margin: 0 auto 4px; display: block; object-fit: contain; }
        .meta { margin-top: 3px; font-size: .9em; }
        .row { display: flex; justify-content: space-between; gap: 8px; padding: 3px 0; border-bottom: 1px dashed #b9b2a8; }
        .row strong { font-weight: 800; text-align: right; }
        .row--muted { color: #4b443b; font-size: .9em; border-bottom: 0; }
        .amount { font-size: 1.3em; font-weight: 800; }
        .items { margin: 8px 0; border-top: 1px dashed #14110d; }
        .item { padding: 5px 0; border-bottom: 1px dashed #b9b2a8; }
        .item__name { font-weight: 800; overflow-wrap: anywhere; }
        .item__meta { font-size: .85em; color: #4b443b; overflow-wrap: anywhere; }
        .barcode { height: 30px; margin: 8px 0 4px; background: repeating-linear-gradient(90deg, #14110d 0 2px, transparent 2px 4px, #14110d 4px 5px, transparent 5px 9px); }
        .footer { margin-top: 10px; text-align: center; font-size: .9em; }
        .footer p { margin: 3px 0; }
    </x-slot:styles>

    <div class="header center">
        @if (($settings['logo'] ?? false) && $restaurant->logoUrl())
            <img class="logo" src="{{ $restaurant->logoUrl() }}" alt="{{ $restaurant->commercial_name }}">
        @endif
        <div class="name">{{ $restaurant->commercial_name }}</div>
        @if (($settings['address'] ?? false) && $restaurant->address)
            <div class="meta">{{ $restaurant->address }}</div>
        @endif
        @if (($settings['phone'] ?? false) && $restaurant->phone)
            <div class="meta">{{ $restaurant->phone }}</div>
        @endif
        <div class="banner">{{ $labels->label('sales_print.internal') }}</div>
    </div>

    <div class="row"><span>{{ $labels->label('cash.receipt.payment') }}</span><strong>#{{ $payment->id }}</strong></div>
    <div class="row"><span>{{ $labels->label('cash.receipt.table') }}</span><strong>{{ $order->session?->table?->name ?? '—' }}</strong></div>
    <div class="row"><span>{{ $labels->label('cash.orders.guests') }}</span><strong>{{ $order->session?->guest_count ?? '—' }}</strong></div>
    <div class="row"><span>{{ $labels->label('cash.receipt.method') }}</span><strong>{{ $payment->method->translate('name', $locale) }}</strong></div>
    <div class="row"><span>{{ $labels->label('cash.receipt.date') }}</span><strong>{{ $payment->confirmed_at?->translatedFormat('d/m H:i') }}</strong></div>
    @if ($payment->reference)
        <div class="row"><span>{{ $labels->label('cash.receipt.reference') }}</span><strong>{{ $payment->reference }}</strong></div>
    @endif

    @if ($settings['cashier'] ?? false)
        <div class="row"><span>{{ $labels->label('sales_print.cashier') }}</span><strong>{{ $payment->creator?->name ?? '—' }}</strong></div>
    @endif
    @if ($settings['seller'] ?? false)
        <div class="row"><span>{{ $labels->label('sales_print.seller') }}</span><strong>{{ $order->creator?->name ?? '—' }}</strong></div>
    @endif

    @if ($items->isNotEmpty())
        <div class="items">
            @foreach ($items as $item)
                <div class="item">
                    <div class="item__name">{{ $labels->menuCode($item->menu_code) }} {{ \App\Support\Quantity::format($item->quantity) }} × {{ $labels->product($item) }}</div>
                    @if ($settings['sku'] ?? false)
                        <div class="item__meta">{{ $labels->label('sales_print.sku') }}: {{ $labels->productCode($item->product) }}</div>
                    @endif
                    @foreach ($item->modifiers as $modifier)
                        <div class="item__meta">+ {{ $labels->modifier($modifier->modifier_id, $modifier->modifier_name) }}</div>
                    @endforeach
                    @if ($item->observation)
                        <div class="item__meta">※ {{ $item->observation }}</div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    <div class="row"><span>{{ $labels->label('sales_print.subtotal') }}</span><strong>{{ $order->currency->format($subtotal, $locale) }}</strong></div>
    @if ($settings['tax_breakdown'] ?? false)
        <div class="row"><span>{{ $labels->label('sales_print.tax_included') }}</span><strong>{{ $order->currency->format($tax, $locale) }}</strong></div>
    @endif
    @if ($order->hasServiceCharge())
        <div class="row"><span>{{ $order->service_charge_label ?: $labels->label('cash.checkout.service_charge') }}</span><strong>{{ $order->formattedServiceCharge($locale) }}</strong></div>
    @endif
    @if ($order->hasDiscount())
        <div class="row"><span>{{ $labels->label('cash.checkout.discount') }}</span><strong>− {{ $order->formattedDiscount($locale) }}</strong></div>
    @endif
    <div class="row amount"><span>{{ $labels->label('sales_print.total') }}</span><strong>{{ $order->formattedTotal($locale) }}</strong></div>

    @if ($payment->change_amount !== null && $payment->change_amount !== '0.0000')
        <div class="row"><span>{{ $labels->label('cash.receipt.change') }}</span><strong>{{ $payment->currency->format($payment->change_amount, $locale) }}</strong></div>
    @endif
    <div class="row"><span>{{ $labels->label('cash.receipt.amount') }}</span><strong>{{ $payment->currency->format($payment->amount, $locale) }}</strong></div>

    @if (($settings['currency_equivalents'] ?? false) && $equivalents !== [])
        @foreach ($equivalents as $equivalent)
            <div class="row row--muted"><span>= {{ $equivalent['currency']->value }}</span><strong>{{ $equivalent['value'] }}</strong></div>
        @endforeach
    @endif
    @foreach ($dailyRates as $rate)
        <div class="row row--muted"><span>{{ $labels->label('sales_print.daily_rates') }} · {{ $rate['currency']->value }}</span><strong>{{ $rate['rate'] }}</strong></div>
    @endforeach

    @if ($settings['barcode'] ?? false)
        <div class="barcode" aria-hidden="true"></div>
    @endif

    <div class="footer">
        @if ($settings['footer_message'] ?? false)
            <p>{{ $settings['footer_message'] }}</p>
        @endif
        @if ($settings['return_policy'] ?? false)
            <p>{{ $settings['return_policy'] }}</p>
        @endif
        <p>{{ $labels->label('printers.not_fiscal') }}</p>
    </div>
</x-print.document>
