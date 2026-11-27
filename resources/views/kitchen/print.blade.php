<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('kitchen.labels.print_title') }} · {{ $ticket->code }}</title>

    <style>
        @page {
            size: {{ $ticket->station->paper_size }}mm auto;
            margin: 4mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            width: {{ $ticket->station->paper_size }}mm;
            max-width: 100%;
            margin: 0 auto;
            padding: 6mm 4mm;
            color: #14110d;
            font-family: "Noto Sans KR", "Malgun Gothic", "Consolas", "Courier New", monospace;
            font-size: 12px;
            line-height: 1.35;
        }

        .print-header {
            text-align: center;
            border-bottom: 1px dashed #14110d;
            padding-bottom: 6px;
            margin-bottom: 8px;
        }

        .print-header__name {
            font-size: 15px;
            font-weight: 800;
            text-transform: uppercase;
        }

        .print-header__meta {
            margin-top: 3px;
            font-size: 10px;
        }

        .copy-banner {
            text-align: center;
            padding: 5px;
            margin-bottom: 8px;
            border: 2px solid #14110d;
            font-weight: 800;
            letter-spacing: 0.08em;
        }

        .print-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3px 8px;
            margin-bottom: 8px;
            font-size: 11px;
        }

        .print-info strong {
            font-weight: 800;
        }

        .print-item {
            padding: 6px 0;
            border-top: 1px dashed #b9b2a8;
        }

        .print-item__name {
            font-size: 13px;
            font-weight: 800;
        }

        .print-item__detail {
            margin-top: 2px;
            font-size: 11px;
        }

        .print-footer {
            margin-top: 10px;
            padding-top: 6px;
            border-top: 1px dashed #14110d;
            text-align: center;
            font-size: 10px;
        }

        .no-print {
            position: sticky;
            top: 0;
            display: flex;
            justify-content: center;
            gap: 8px;
            padding: 8px;
            margin: -6mm -4mm 10mm;
            background: #faf7f0;
            border-bottom: 1px solid #ddd6ca;
        }

        .no-print button {
            min-height: 44px;
            padding: 8px 16px;
            font-size: 13px;
            font-weight: 700;
            color: #fff;
            background: #1f1b16;
            border: 0;
            border-radius: 10px;
            cursor: pointer;
        }

        @media print {
            .no-print {
                display: none !important;
            }

            body {
                padding: 0;
            }
        }
    </style>
</head>

<body>
    <div class="no-print">
        <button type="button" onclick="window.print()">{{ __('kitchen.actions.print') }}</button>
        <button type="button" onclick="window.close()">{{ __('common.close') }}</button>
    </div>

    @if ($copy)
        <div class="copy-banner">{{ __('kitchen.labels.copy') }}</div>
    @endif

    <div class="print-header">
        <div class="print-header__name">{{ $restaurant->commercial_name }}</div>
        <div class="print-header__meta">
            {{ $restaurant->address }}
            @if ($restaurant->phone)
                · {{ $restaurant->phone }}
            @endif
        </div>
        <div class="print-header__meta">{{ __('kitchen.labels.print_title') }} · {{ $ticket->station->translate('name') }}</div>
    </div>

    <div class="print-info">
        <span><strong>{{ __('kitchen.labels.code') }}:</strong> {{ $ticket->code }}</span>
        <span><strong>{{ __('kitchen.labels.table') }}:</strong> {{ $ticket->order->session?->table?->name ?? '—' }}</span>
        <span><strong>{{ __('kitchen.labels.guests') }}:</strong> {{ $ticket->order->session?->guest_count ?? '—' }}</span>
        <span><strong>{{ __('kitchen.labels.sent_at') }}:</strong> {{ $ticket->sent_at->translatedFormat('d/m H:i') }}</span>
        <span><strong>{{ __('pos.waiter') }}:</strong> {{ $ticket->creator->name }}</span>
        @if ($copy)
            <span><strong>{{ __('kitchen.labels.reprint_count') }}:</strong> {{ $ticket->reprint_count }}</span>
        @endif
    </div>

    @foreach ($ticket->items as $item)
        <div class="print-item">
            <div class="print-item__name">{{ \App\Support\Quantity::format($item->quantity) }} × {{ $item->product_name }}</div>
            @foreach ($item->modifiersList() as $modifier)
                <div class="print-item__detail">+ {{ $modifier['name'] }}</div>
            @endforeach
            @if ($item->observation)
                <div class="print-item__detail">※ {{ $item->observation }}</div>
            @endif
        </div>
    @endforeach

    <div class="print-footer">
        {{ __('kitchen.labels.precheck_notice') }}
    </div>
</body>

</html>
