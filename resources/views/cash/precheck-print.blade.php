@php
    use App\Services\PrintTextService;
    use Brick\Math\BigDecimal;
    use Brick\Math\RoundingMode;

    $labels = app(PrintTextService::class);
    $order = $precheck->order;
    $subtotal = $order->subtotal();
    $tax = BigDecimal::of($subtotal)
        ->minus(BigDecimal::of($subtotal)->dividedBy('1.1', 4, RoundingMode::HalfUp))
        ->toScale(4, RoundingMode::HalfUp)
        ->__toString();
    $locale = app()->getLocale();
@endphp

<x-print.document :settings="$settings" :title="__('cash.checkout.precheck').' · '.$precheck->code" :copy="$copy">
    <x-slot:styles>
        .header { border-bottom: 1px dashed #14110d; padding-bottom: 6px; margin-bottom: 8px; }
        .name { font-size: 1.25em; font-weight: 800; text-transform: uppercase; }
        .meta { margin-top: 3px; font-size: .9em; }
        .info { display: grid; grid-template-columns: 1fr 1fr; gap: 3px 8px; margin-bottom: 8px; font-size: .92em; }
        .line { padding: 6px 0; border-top: 1px dashed #b9b2a8; }
        .line strong { font-size: 1.05em; overflow-wrap: anywhere; }
        .note { font-size: .88em; color: #444; overflow-wrap: anywhere; }
        .row { display: flex; justify-content: space-between; gap: 8px; font-size: .92em; }
        .row--muted { color: #4b443b; }
        .total { display: flex; justify-content: space-between; margin-top: 10px; padding-top: 8px;
            border-top: 2px solid #14110d; font-size: 1.25em; font-weight: 800; }
        .barcode { height: 28px; margin: 8px 0 4px; background: repeating-linear-gradient(90deg, #14110d 0 2px, transparent 2px 4px, #14110d 4px 5px, transparent 5px 9px); }
        .footer { margin-top: 10px; text-align: center; font-size: .9em; }
    </x-slot:styles>

    <div class="header center">
        <div class="name">{{ $restaurant->commercial_name }}</div>
        @if (($settings['address'] ?? false) && $restaurant->address)
            <div class="meta">{{ $restaurant->address }}</div>
        @endif
        @if (($settings['phone'] ?? false) && $restaurant->phone)
            <div class="meta">{{ $restaurant->phone }}</div>
        @endif
        <div class="meta">{{ $labels->label('cash.checkout.precheck') }} · {{ $precheck->code }}</div>
    </div>

    <div class="info">
        <span><strong>{{ $labels->label('cash.orders.table') }}:</strong> {{ $order->session?->table?->name ?? '—' }}</span>
        <span><strong>{{ $labels->label('cash.orders.guests') }}:</strong> {{ $order->session?->guest_count ?? '—' }}</span>
        <span><strong>{{ $labels->label('cash.checkout.date') }}:</strong> {{ $precheck->printed_at?->translatedFormat('d/m H:i') }}</span>
        <span><strong>{{ $labels->label('pos.waiter') }}:</strong> {{ $precheck->creator->name }}</span>
    </div>

    @foreach ($order->items as $item)
        @if (! $item->status->isCancelled())
            <div class="line">
                <strong>{{ $labels->menuCode($item->menu_code) }} {{ \App\Support\Quantity::format($item->quantity) }} × {{ $labels->product($item) }}</strong>
                @if ($settings['sku'] ?? false)
                    <div class="note">{{ $labels->label('sales_print.sku') }}: {{ $labels->productCode($item->product) }}</div>
                @endif
                @foreach ($item->modifiers as $modifier)
                    <div class="note">+ {{ $labels->modifier($modifier->modifier_id, $modifier->modifier_name) }}</div>
                @endforeach
                @if ($item->observation)
                    <div class="note">※ {{ $item->observation }}</div>
                @endif
                <div class="note">{{ $item->added_at?->translatedFormat('H:i') }}</div>
            </div>
        @endif
    @endforeach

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
    <div class="total">
        <span>{{ $labels->label('cash.checkout.total') }}</span>
        <span>{{ $order->formattedTotal($locale) }}</span>
    </div>

    @if (($settings['currency_equivalents'] ?? false) && $equivalents !== [])
        @foreach ($equivalents as $equivalent)
            <div class="row row--muted"><span>= {{ $equivalent['currency']->value }}</span><strong>{{ $equivalent['value'] }}</strong></div>
        @endforeach
    @endif
    @foreach ($dailyRates as $rate)
        <div class="row row--muted"><span>{{ $labels->label('sales_print.daily_rates') }} · {{ $rate['currency']->value }}</span><strong>{{ $rate['rate'] }}</strong></div>
    @endforeach
    @if ($settings['cashier'] ?? false)
        <div class="row row--muted"><span>{{ $labels->label('sales_print.cashier') }}</span><strong>{{ $precheck->creator->name }}</strong></div>
    @endif
    @if ($settings['seller'] ?? false)
        <div class="row row--muted"><span>{{ $labels->label('sales_print.seller') }}</span><strong>{{ $order->creator?->name ?? '—' }}</strong></div>
    @endif

    @if ($settings['barcode'] ?? false)
        <div class="barcode" aria-hidden="true"></div>
    @endif

    <div class="footer">
        @if ($settings['footer_message'] ?? false)
            <p>{{ $settings['footer_message'] }}</p>
        @endif
        <p>{{ $labels->label('kitchen.labels.precheck_notice') }}</p>
    </div>
</x-print.document>
