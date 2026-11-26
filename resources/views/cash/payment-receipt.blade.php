<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <title>{{ __('cash.receipt.title') }} · {{ $payment->id }}</title>
    <style>
        @page { size: 80mm auto; margin: 4mm; }
        * { box-sizing: border-box; }
        body { width: 80mm; max-width: 100%; margin: 0 auto; padding: 6mm 4mm; color: #14110d;
            font-family: "Noto Sans KR", "Malgun Gothic", Consolas, "Courier New", monospace;
            font-size: 12px; line-height: 1.4; }
        .center { text-align: center; }
        .banner { padding: 5px; border: 2px solid #14110d; font-weight: 800; letter-spacing: .08em; }
        .header { margin-bottom: 10px; }
        .name { font-size: 15px; font-weight: 800; text-transform: uppercase; }
        .meta { margin-top: 3px; font-size: 10px; }
        .row { display: flex; justify-content: space-between; padding: 4px 0; border-bottom: 1px dashed #b9b2a8; }
        .row strong { font-weight: 800; }
        .amount { font-size: 16px; font-weight: 800; }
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

    <div class="header center">
        <div class="name">{{ $restaurant->commercial_name }}</div>
        <div class="meta">{{ $restaurant->address }}</div>
        <div class="banner">{{ __('cash.receipt.internal') }}</div>
    </div>

    <div class="row"><span>{{ __('cash.receipt.payment') }}</span><strong>#{{ $payment->id }}</strong></div>
    <div class="row"><span>{{ __('cash.receipt.table') }}</span><strong>{{ $payment->order->session?->table?->name ?? '—' }}</strong></div>
    <div class="row"><span>{{ __('cash.receipt.method') }}</span><strong>{{ $payment->method->translate('name', app()->getLocale()) }}</strong></div>
    <div class="row"><span>{{ __('cash.receipt.date') }}</span><strong>{{ $payment->confirmed_at?->translatedFormat('d/m H:i') }}</strong></div>
    @if ($payment->reference)
        <div class="row"><span>{{ __('cash.receipt.reference') }}</span><strong>{{ $payment->reference }}</strong></div>
    @endif
    @if ($payment->change_amount !== null && $payment->change_amount !== '0.0000')
        <div class="row"><span>{{ __('cash.receipt.change') }}</span><strong>{{ $payment->currency->format($payment->change_amount, app()->getLocale()) }}</strong></div>
    @endif

    <div class="row amount"><span>{{ __('cash.receipt.amount') }}</span><strong>{{ $payment->currency->format($payment->amount, app()->getLocale()) }}</strong></div>

    <div class="footer">{{ __('cash.receipt.not_fiscal') }}</div>
</body>

</html>
