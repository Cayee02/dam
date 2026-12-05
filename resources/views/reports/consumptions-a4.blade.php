@php
    $dateLabel = $date->translatedFormat('l d/m/Y');
    $primary = $restaurant->primary_color ?: '#B83A2D';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('reports.consumptions.title') }} · {{ $date->format('d/m/Y') }}</title>

    <style>
        @page {
            size: A4 portrait;
            margin: 12mm 10mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            color: #1f1b16;
            background: #fff;
            font-family: "Segoe UI", Arial, Helvetica, sans-serif;
            font-size: 10.5px;
            line-height: 1.4;
        }

        .toolbar {
            position: sticky;
            top: 0;
            z-index: 10;
            display: flex;
            justify-content: center;
            gap: 8px;
            padding: 10px;
            margin-bottom: 10px;
            background: #faf7f0;
            border-bottom: 1px solid #ddd6ca;
        }

        .toolbar button {
            min-height: 44px;
            padding: 8px 18px;
            color: #fff;
            background: #1f1b16;
            border: 0;
            border-radius: 10px;
            font: inherit;
            font-weight: 700;
            cursor: pointer;
        }

        .sheet {
            max-width: 190mm;
            margin: 0 auto;
        }

        .header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 18px;
            padding-bottom: 10px;
            border-bottom: 2px solid {{ $primary }};
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
        }

        .brand img {
            width: 48px;
            height: 48px;
            object-fit: contain;
        }

        .brand h1 {
            margin: 0;
            font-size: 18px;
            line-height: 1.15;
        }

        .brand p,
        .meta p {
            margin: 3px 0 0;
            color: #6f675e;
            font-size: 9.5px;
        }

        .meta {
            text-align: right;
            white-space: nowrap;
        }

        .meta h2 {
            margin: 0;
            color: {{ $primary }};
            font-size: 14px;
        }

        .meta .internal {
            display: inline-block;
            margin-top: 4px;
            padding: 2px 6px;
            color: {{ $primary }};
            border: 1px solid {{ $primary }};
            border-radius: 4px;
            font-size: 8px;
            font-weight: 800;
            letter-spacing: .06em;
            text-transform: uppercase;
        }

        .summary {
            display: flex;
            gap: 8px;
            margin: 10px 0 12px;
        }

        .summary div {
            flex: 1;
            padding: 7px 9px;
            background: #faf8f4;
            border: 1px solid #e9e3d8;
            border-radius: 7px;
        }

        .summary span {
            display: block;
            color: #6f675e;
            font-size: 8px;
            font-weight: 700;
            letter-spacing: .04em;
            text-transform: uppercase;
        }

        .summary strong {
            display: block;
            margin-top: 2px;
            font-size: 13px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            display: table-header-group;
        }

        th {
            padding: 6px 5px;
            color: #6f675e;
            background: #f3efe7;
            border-bottom: 1px solid #dcd5c9;
            font-size: 8px;
            font-weight: 800;
            letter-spacing: .04em;
            text-align: left;
            text-transform: uppercase;
        }

        td {
            padding: 6px 5px;
            vertical-align: top;
            border-bottom: 1px solid #e9e3d8;
        }

        tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .muted {
            color: #6f675e;
            font-size: 9px;
        }

        .products {
            display: grid;
            gap: 2px;
        }

        .product {
            display: flex;
            justify-content: space-between;
            gap: 10px;
        }

        .product span:last-child {
            white-space: nowrap;
            color: #6f675e;
        }

        .product-meta {
            color: #6f675e;
            font-size: 9px;
        }

        .total {
            text-align: right;
            white-space: nowrap;
        }

        .total strong {
            font-size: 11px;
        }

        .empty {
            padding: 22px 8px;
            color: #6f675e;
            text-align: center;
        }

        .footer {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            margin-top: 12px;
            padding-top: 6px;
            color: #6f675e;
            border-top: 1px solid #dcd5c9;
            font-size: 8.5px;
        }

        @media print {
            .toolbar {
                display: none !important;
            }

            .sheet {
                max-width: none;
            }
        }
    </style>
</head>

<body>
    <div class="toolbar">
        <button type="button" onclick="window.print()">{{ __('reports.consumptions.print') }}</button>
        <button type="button" onclick="window.close()">{{ __('reports.consumptions.close') }}</button>
    </div>

    <div class="sheet">
        <header class="header">
            <div class="brand">
                @if ($restaurant->logoUrl())
                    <img src="{{ $restaurant->logoUrl() }}" alt="{{ $restaurant->commercial_name }}">
                @endif
                <div>
                    <h1>{{ $restaurant->commercial_name }}</h1>
                    <p>
                        @if ($restaurant->address){{ $restaurant->address }}@endif
                        @if ($restaurant->phone) · {{ $restaurant->phone }}@endif
                    </p>
                </div>
            </div>
            <div class="meta">
                <h2>{{ __('reports.consumptions.title') }}</h2>
                <p>{{ $dateLabel }}</p>
                <span class="internal">{{ __('reports.consumptions.internal') }}</span>
            </div>
        </header>

        <section class="summary">
            <div>
                <span>{{ __('reports.consumptions.consumptions_count') }}</span>
                <strong>{{ $data['consumptions_count'] }}</strong>
            </div>
            <div>
                <span>{{ __('reports.consumptions.items_count') }}</span>
                <strong>{{ \App\Support\Quantity::format($data['items_count']) }}</strong>
            </div>
            <div>
                <span>{{ __('reports.consumptions.day_total') }}</span>
                @forelse ($data['totals'] as $totalRow)
                    <strong>{{ $totalRow['currency']->format($totalRow['total']) }}</strong>
                @empty
                    <strong>{{ $restaurant->base_currency->format('0') }}</strong>
                @endforelse
            </div>
        </section>

        <table>
            <thead>
                <tr>
                    <th style="width: 15%">{{ __('reports.consumptions.table_client_header') }}</th>
                    <th style="width: 7%">{{ __('reports.consumptions.time') }}</th>
                    <th style="width: 14%">{{ __('reports.consumptions.waiter') }}</th>
                    <th style="width: 8%">{{ __('reports.consumptions.order') }}</th>
                    <th style="width: 38%">{{ __('reports.consumptions.products') }}</th>
                    <th style="width: 18%; text-align: right">{{ __('reports.consumptions.total') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($data['consumptions'] as $row)
                    <tr>
                        <td>
                            <strong>{{ $row['table'] }}</strong>
                            <div class="muted">
                                {{ __('reports.consumptions.client_number', ['number' => $row['client_number']]) }}
                            </div>
                            @if ($row['area'])
                                <div class="muted">{{ $row['area'] }}</div>
                            @endif
                        </td>
                        <td>{{ $row['created_at']->format('H:i') }}</td>
                        <td>{{ $row['waiter'] ?? '—' }}</td>
                        <td>#{{ $row['order']->id }}</td>
                        <td>
                            <div class="products">
                                @foreach ($row['items'] as $item)
                                    <div class="product">
                                        <span>{{ \App\Support\Quantity::format($item->quantity) }} × {{ $item->product_name }}</span>
                                        <span>{{ $item->currency->format($item->lineTotal()) }}</span>
                                    </div>
                                    @if ($item->modifiers->isNotEmpty())
                                        <div class="product-meta">+ {{ $item->modifiers->pluck('modifier_name')->implode(', ') }}</div>
                                    @endif
                                    @if ($item->observation)
                                        <div class="product-meta">※ {{ $item->observation }}</div>
                                    @endif
                                @endforeach
                            </div>
                        </td>
                        <td class="total">
                            <strong>{{ $row['order']->currency->format($row['total']) }}</strong>
                            @if ($row['has_service_charge'] || $row['has_discount'])
                                <div class="muted">{{ __('reports.consumptions.subtotal') }}: {{ $row['order']->currency->format($row['subtotal']) }}</div>
                            @endif
                            @if ($row['has_service_charge'])
                                <div class="muted">{{ __('reports.consumptions.service_charge') }}: {{ $row['order']->currency->format($row['service_charge']) }}</div>
                            @endif
                            @if ($row['has_discount'])
                                <div class="muted">{{ __('reports.consumptions.discount') }}: − {{ $row['order']->currency->format($row['discount']) }}</div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="empty">{{ __('reports.consumptions.empty') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <footer class="footer">
            <span>{{ $restaurant->commercial_name }} · {{ __('reports.consumptions.title') }}</span>
            <span>{{ __('reports.consumptions.generated_at') }}: {{ now()->format('d/m/Y H:i') }}</span>
        </footer>
    </div>
</body>

</html>
