<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <title>{{ __('cash.checkout.precheck') }} · {{ $precheck->code }}</title>
    <style>
        @page { size: 80mm auto; margin: 4mm; }
        * { box-sizing: border-box; }
        body { width: 80mm; max-width: 100%; margin: 0 auto; padding: 6mm 4mm; color: #14110d;
            font-family: "Noto Sans KR", "Malgun Gothic", Consolas, "Courier New", monospace;
            font-size: 12px; line-height: 1.35; }
        .center { text-align: center; }
        .header { border-bottom: 1px dashed #14110d; padding-bottom: 6px; margin-bottom: 8px; }
        .name { font-size: 15px; font-weight: 800; text-transform: uppercase; }
        .meta { margin-top: 3px; font-size: 10px; }
        .copy { text-align: center; padding: 5px; margin-bottom: 8px; border: 2px solid #14110d;
            font-weight: 800; letter-spacing: .08em; }
        .info { display: grid; grid-template-columns: 1fr 1fr; gap: 3px 8px; margin-bottom: 8px; font-size: 11px; }
        .line { padding: 6px 0; border-top: 1px dashed #b9b2a8; }
        .line strong { font-size: 13px; }
        .note { font-size: 11px; color: #444; }
        .total { display: flex; justify-content: space-between; margin-top: 10px; padding-top: 8px;
            border-top: 2px solid #14110d; font-size: 15px; font-weight: 800; }
        .footer { margin-top: 10px; text-align: center; font-size: 10px; }
        .no-print { position: sticky; top: 0; display: flex; justify-content: center; gap: 8px;
            padding: 8px; margin: -6mm -4mm 10mm; background: #faf7f0; border-bottom: 1px solid #ddd6ca; }
        .no-print button { min-height: 44px; padding: 8px 16px; font-weight: 700; color: #fff;
            background: #1f1b16; border: 0; border-radius: 10px; cursor: pointer; }
        @media print { .no-print { display: none !important; } body { padding: 0; } }
    </style>
</head>

<body>
    <div class="no-print">
        <button type="button" onclick="window.print()">{{ __('cash.receipt.print') }}</button>
        <button type="button" onclick="window.close()">{{ __('cash.receipt.close') }}</button>
    </div>

    @if ($copy)
        <div class="copy">{{ __('kitchen.labels.copy') }}</div>
    @endif

    <div class="header center">
        <div class="name">{{ $restaurant->commercial_name }}</div>
        <div class="meta">{{ $restaurant->address }}</div>
        <div class="meta">{{ __('cash.checkout.precheck') }} · {{ $precheck->code }}</div>
    </div>

    <div class="info">
        <span><strong>{{ __('cash.orders.table') }}:</strong> {{ $precheck->order->session?->table?->name ?? '—' }}</span>
        <span><strong>{{ __('cash.orders.guests') }}:</strong> {{ $precheck->order->session?->guest_count ?? '—' }}</span>
        <span><strong>{{ __('cash.checkout.date') }}:</strong> {{ $precheck->printed_at?->translatedFormat('d/m H:i') }}</span>
        <span><strong>{{ __('pos.waiter') }}:</strong> {{ $precheck->creator->name }}</span>
    </div>

    @foreach ($precheck->order->items as $item)
        @if (! $item->status->isCancelled())
            <div class="line">
                <strong>{{ \App\Support\Quantity::format($item->quantity) }} × {{ $item->product_name }}</strong>
                @foreach ($item->modifiers as $modifier)
                    <div class="note">+ {{ $modifier->modifier_name }}</div>
                @endforeach
                @if ($item->observation)
                    <div class="note">※ {{ $item->observation }}</div>
                @endif
                <div class="note">{{ $item->added_at?->translatedFormat('H:i') }}</div>
            </div>
        @endif
    @endforeach

    <div class="total">
        <span>{{ __('cash.checkout.total') }}</span>
        <span>{{ $precheck->order->formattedTotal(app()->getLocale()) }}</span>
    </div>

    <div class="footer">{{ __('kitchen.labels.precheck_notice') }}</div>
</body>

</html>
