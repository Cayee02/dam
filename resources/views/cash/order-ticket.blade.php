@php
    use App\Services\PrintTextService;
    use Brick\Math\BigDecimal;
    use Brick\Math\RoundingMode;

    $labels = app(PrintTextService::class);
    $items = $order->items->filter(fn ($item) => ! $item->status->isCancelled());
    $payments = $order->payments->filter(fn ($payment) => $payment->status->countsTowardsBalance());
    $subtotal = $order->subtotal();
    $tax = BigDecimal::of($subtotal)
        ->minus(BigDecimal::of($subtotal)->dividedBy('1.1', 4, RoundingMode::HalfUp))
        ->toScale(4, RoundingMode::HalfUp)
        ->__toString();
    $locale = app()->getLocale();
@endphp

<x-print.document :settings="$settings" :title="__('order_ticket.title').' · #'.$order->id">
    <x-slot:styles>
        .banner { padding: 5px; border: 2px solid #14110d; font-weight: 800; letter-spacing: .06em; font-size: .85em; }
        .header { margin-bottom: 10px; }
        .name { font-size: 1.3em; font-weight: 800; text-transform: uppercase; }
        .logo { max-width: 42px; max-height: 42px; margin: 0 auto 4px; display: block; object-fit: contain; }
        .meta { margin-top: 3px; font-size: .9em; }
        .info { display: grid; grid-template-columns: 1fr 1fr; gap: 3px 8px; font-size: .92em; }
        .row { display: flex; justify-content: space-between; gap: 8px; padding: 3px 0; border-bottom: 1px dashed #b9b2a8; }
        .row strong { text-align: right; }
        .row--muted { font-size: .88em; border-bottom: 0; color: #4b443b; }
        .items { margin: 8px 0; border-top: 1px dashed #14110d; }
        .item { padding: 5px 0; border-bottom: 1px dashed #b9b2a8; }
        .item__name { font-weight: 800; overflow-wrap: anywhere; }
        .item__meta { font-size: .85em; color: #4b443b; overflow-wrap: anywhere; }
        .total { display: flex; justify-content: space-between; margin-top: 8px; padding-top: 6px;
            border-top: 2px solid #14110d; font-size: 1.25em; font-weight: 800; }
        .settled { text-align: center; margin: 8px 0; padding: 5px; border: 2px solid #14110d; font-weight: 800; }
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

    <div class="info">
        <span><strong>{{ $labels->label('order_ticket.ticket') }}:</strong> #{{ $order->id }}</span>
        <span><strong>{{ $labels->label('cash.orders.table') }}:</strong> {{ $order->session?->table?->name ?? '—' }}</span>
        <span><strong>{{ $labels->label('cash.orders.guests') }}:</strong> {{ $order->session?->guest_count ?? '—' }}</span>
        <span><strong>{{ $labels->label('pos.waiter') }}:</strong> {{ $order->creator?->name ?? '—' }}</span>
        <span><strong>{{ $labels->label('order_ticket.date') }}:</strong> {{ $order->updated_at?->translatedFormat('d/m H:i') }}</span>
    </div>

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
    <div class="total"><span>{{ $labels->label('sales_print.total') }}</span><span>{{ $order->formattedTotal($locale) }}</span></div>

    <div class="settled">{{ $labels->label('order_ticket.settled') }}</div>

    <div class="items">
        @foreach ($payments as $payment)
            <div class="item">
                <div class="item__name">{{ $labels->label('cash.receipt.method') }}: {{ $payment->method->translate('name', $locale) }}</div>
                <div class="item__meta">{{ $labels->label('order_ticket.amount') }}: {{ $payment->currency->format($payment->amount, $locale) }}</div>
                @if ($payment->reference)
                    <div class="item__meta">{{ $labels->label('cash.receipt.reference') }}: {{ $payment->reference }}</div>
                @endif
                <div class="item__meta">{{ $labels->label('cash.receipt.date') }}: {{ $payment->confirmed_at?->translatedFormat('d/m H:i') }}</div>
                @if (($settings['cashier'] ?? false) && $payment->creator)
                    <div class="item__meta">{{ $labels->label('sales_print.cashier') }}: {{ $payment->creator->name }}</div>
                @endif
            </div>
        @endforeach
    </div>

    <div class="row"><span>{{ $labels->label('order_ticket.paid') }}</span><strong>{{ $order->formattedPaid($locale) }}</strong></div>
    <div class="row"><span>{{ $labels->label('cash.orders.balance') }}</span><strong>{{ $order->currency->format($order->balance(), $locale) }}</strong></div>

    @if ($settings['barcode'] ?? false)
        <div class="barcode" aria-hidden="true"></div>
    @endif

    <div class="footer">
        @if ($settings['footer_message'] ?? false)
            <p>{{ $settings['footer_message'] }}</p>
        @endif
        <p>{{ $labels->label('order_ticket.notice') }}</p>
        <p>{{ $labels->label('printers.not_fiscal') }}</p>
    </div>
</x-print.document>
