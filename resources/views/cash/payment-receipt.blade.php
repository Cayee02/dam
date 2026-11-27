@php
    $paper = (string) ($settings['paper'] ?? '80');
    $fontPx = ['small' => 10, 'medium' => 12, 'large' => 14][$settings['font_size'] ?? 'small'] ?? 10;
    $weight = ['normal' => 400, 'high' => 600, 'max' => 800][$settings['intensity'] ?? 'high'] ?? 600;
    $copies = max(1, min(3, (int) ($settings['copies'] ?? 1)));
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <title>{{ __('cash.receipt.title') }} · #{{ $payment->id }}</title>
    <style>
        @page { size: {{ $paper }}mm auto; margin: 4mm; }
        * { box-sizing: border-box; }
        body { width: {{ $paper }}mm; max-width: 100%; margin: 0 auto; padding: 6mm 4mm; color: #14110d;
            font-family: "Noto Sans KR", "Malgun Gothic", Consolas, "Courier New", monospace;
            font-size: {{ $fontPx }}px; font-weight: {{ $weight }}; line-height: 1.4; }
        .center { text-align: center; }
        .banner { padding: 5px; border: 2px solid #14110d; font-weight: 800; letter-spacing: .06em; font-size: .85em; }
        .header { margin-bottom: 10px; }
        .name { font-size: 1.35em; font-weight: 800; text-transform: uppercase; }
        .logo { max-width: 42px; max-height: 42px; margin: 0 auto 4px; display: block; object-fit: contain; }
        .meta { margin-top: 3px; font-size: .9em; }
        .row { display: flex; justify-content: space-between; gap: 8px; padding: 3px 0; border-bottom: 1px dashed #b9b2a8; }
        .row strong { font-weight: 800; white-space: nowrap; }
        .amount { font-size: 1.35em; font-weight: 800; }
        .muted { color: #4b443b; font-size: .9em; }
        .barcode { height: 30px; margin: 8px 0 4px; background: repeating-linear-gradient(90deg, #14110d 0 2px, transparent 2px 4px, #14110d 4px 5px, transparent 5px 9px); }
        .footer { margin-top: 10px; text-align: center; font-size: .9em; }
        .footer p { margin: 3px 0; }
        .no-print { position: sticky; top: 0; display: flex; justify-content: center; gap: 8px;
            padding: 8px; margin: -6mm -4mm 10mm; background: #faf7f0; border-bottom: 1px solid #ddd6ca; }
        .no-print button { min-height: 44px; padding: 8px 16px; font-weight: 700; color: #fff;
            background: #1f1b16; border: 0; border-radius: 10px; cursor: pointer; }
        .page-break { break-after: page; page-break-after: always; height: 0; }
        @media print { .no-print { display: none !important; } body { padding: 0; } }
    </style>
</head>

<body>
    <div class="no-print">
        <button type="button" onclick="window.print()">{{ __('cash.receipt.print') }}</button>
        <button type="button" onclick="window.close()">{{ __('cash.receipt.close') }}</button>
    </div>

    @for ($copy = 1; $copy <= $copies; $copy++)
        <div class="receipt">
            <div class="header center">
                @if (($settings['logo'] ?? false) && $restaurant->logoUrl())
                    <img class="logo" src="{{ $restaurant->logoUrl() }}" alt="{{ $restaurant->commercial_name }}">
                @endif
                <div class="name">{{ $restaurant->commercial_name }}</div>
                @if ($settings['address'] ?? false)
                    <div class="meta">{{ $restaurant->address }}</div>
                @endif
                @if ($settings['phone'] ?? false)
                    <div class="meta">{{ $restaurant->phone }}</div>
                @endif
                <div class="banner">{{ __('sales_print.internal') }}</div>
            </div>

            <div class="row"><span>{{ __('cash.receipt.payment') }}</span><strong>#{{ $payment->id }}</strong></div>
            <div class="row"><span>{{ __('cash.receipt.table') }}</span><strong>{{ $payment->order->session?->table?->name ?? '—' }}</strong></div>
            <div class="row"><span>{{ __('cash.receipt.method') }}</span><strong>{{ $payment->method->translate('name', app()->getLocale()) }}</strong></div>
            <div class="row"><span>{{ __('cash.receipt.date') }}</span><strong>{{ $payment->confirmed_at?->translatedFormat('d/m H:i') }}</strong></div>
            @if ($payment->reference)
                <div class="row"><span>{{ __('cash.receipt.reference') }}</span><strong>{{ $payment->reference }}</strong></div>
            @endif
            @if ($settings['cashier'] ?? false)
                <div class="row"><span>{{ __('sales_print.cashier') }}</span><strong>{{ $payment->creator?->name ?? '—' }}</strong></div>
            @endif
            @if ($payment->change_amount !== null && $payment->change_amount !== '0.0000')
                <div class="row"><span>{{ __('cash.receipt.change') }}</span><strong>{{ $payment->currency->format($payment->change_amount, app()->getLocale()) }}</strong></div>
            @endif

            <div class="row amount"><span>{{ __('cash.receipt.amount') }}</span><strong>{{ $payment->currency->format($payment->amount, app()->getLocale()) }}</strong></div>

            @if (($settings['currency_equivalents'] ?? false) && $equivalents !== [])
                @foreach ($equivalents as $equivalent)
                    <div class="row muted"><span>= {{ $equivalent['currency']->value }}</span><strong>{{ $equivalent['value'] }}</strong></div>
                @endforeach
            @endif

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
                <p>{{ __('cash.receipt.not_fiscal') }}</p>
            </div>
        </div>

        @if ($copy < $copies)
            <div class="page-break"></div>
        @endif
    @endfor

    @if ($settings['auto_print'] ?? false)
        <script>
            window.addEventListener('load', () => window.print());
        </script>
    @endif
</body>

</html>
