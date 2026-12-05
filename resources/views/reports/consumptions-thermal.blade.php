@php
    use App\Support\Quantity;
    use Brick\Math\BigDecimal;

    $currency = $restaurant->base_currency;
@endphp

<x-print.document :settings="$settings" :title="__('reports.consumptions.title').' · '.$date->format('d/m/Y')">
    <x-slot:styles>
        .report-title {
            text-align: center;
            font-size: 1.15em;
            font-weight: 800;
            letter-spacing: .04em;
            text-transform: uppercase;
        }

        .report-subtitle {
            text-align: center;
            font-size: .9em;
            margin-top: 2px;
        }

        .report-summary {
            display: flex;
            justify-content: space-between;
            gap: 6px;
            padding: 5px 0;
            margin: 7px 0;
            border-top: 1px solid #14110d;
            border-bottom: 1px solid #14110d;
        }

        .report-summary span {
            display: block;
            font-size: .82em;
            text-transform: uppercase;
        }

        .report-summary strong {
            display: block;
            font-size: 1em;
        }

        .consumption {
            padding: 6px 0;
            border-bottom: 1px dashed #14110d;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .consumption__head {
            display: flex;
            justify-content: space-between;
            gap: 8px;
            font-weight: 800;
        }

        .consumption__meta {
            margin-top: 2px;
            font-size: .88em;
        }

        .item {
            display: flex;
            justify-content: space-between;
            gap: 8px;
            margin-top: 3px;
        }

        .item__name {
            min-width: 0;
            overflow-wrap: anywhere;
        }

        .item__price {
            white-space: nowrap;
        }

        .item__meta {
            padding-left: 8px;
            font-size: .86em;
        }

        .consumption__totals {
            margin-top: 4px;
            padding-top: 3px;
            border-top: 1px dotted #14110d;
        }

        .consumption__totals div {
            display: flex;
            justify-content: space-between;
            gap: 8px;
        }

        .consumption__totals .is-total {
            font-weight: 800;
        }

        .day-total {
            display: flex;
            justify-content: space-between;
            gap: 8px;
            margin-top: 8px;
            padding-top: 6px;
            border-top: 2px solid #14110d;
            font-size: 1.1em;
            font-weight: 800;
        }

        .report-footer {
            margin-top: 8px;
            font-size: .82em;
            text-align: center;
        }
    </x-slot:styles>

    <div class="report-title">{{ $restaurant->commercial_name }}</div>
    <div class="report-title">{{ __('reports.consumptions.title') }}</div>
    <div class="report-subtitle">{{ $date->translatedFormat('l d/m/Y') }}</div>

    <div class="report-summary">
        <div>
            <span>{{ __('reports.consumptions.consumptions_count') }}</span>
            <strong>{{ $data['consumptions_count'] }}</strong>
        </div>
        <div>
            <span>{{ __('reports.consumptions.items_count') }}</span>
            <strong>{{ Quantity::format($data['items_count']) }}</strong>
        </div>
        <div style="text-align: right">
            <span>{{ __('reports.consumptions.day_total') }}</span>
            @forelse ($data['totals'] as $totalRow)
                <strong>{{ $totalRow['currency']->format($totalRow['total']) }}</strong>
            @empty
                <strong>{{ $currency->format('0') }}</strong>
            @endforelse
        </div>
    </div>

    @forelse ($data['consumptions'] as $row)
        <div class="consumption">
            <div class="consumption__head">
                <span>{{ $row['label'] }}</span>
                <span>{{ $row['order']->currency->format($row['total']) }}</span>
            </div>

            <div class="consumption__meta">
                {{ __('reports.consumptions.order') }} #{{ $row['order']->id }}
                · {{ $row['created_at']->format('H:i') }}
                @if ($row['waiter'])
                    · {{ __('reports.consumptions.waiter') }}: {{ $row['waiter'] }}
                @endif
            </div>

            @foreach ($row['items'] as $item)
                <div class="item">
                    <span class="item__name">{{ Quantity::format($item->quantity) }} × {{ $item->product_name }}</span>
                    <span class="item__price">{{ $item->currency->format($item->lineTotal()) }}</span>
                </div>
                @foreach ($item->modifiers as $modifier)
                    <div class="item__meta">+ {{ $modifier->modifier_name }}</div>
                @endforeach
                @if ($item->observation)
                    <div class="item__meta">※ {{ $item->observation }}</div>
                @endif
            @endforeach

            @if (BigDecimal::of($row['service_charge'])->compareTo(BigDecimal::zero()) > 0 || BigDecimal::of($row['discount'])->compareTo(BigDecimal::zero()) > 0)
                <div class="consumption__totals">
                    <div>
                        <span>{{ __('reports.consumptions.subtotal') }}</span>
                        <span>{{ $row['order']->currency->format($row['subtotal']) }}</span>
                    </div>
                    @if (BigDecimal::of($row['service_charge'])->compareTo(BigDecimal::zero()) > 0)
                        <div>
                            <span>{{ __('reports.consumptions.service_charge') }}</span>
                            <span>{{ $row['order']->currency->format($row['service_charge']) }}</span>
                        </div>
                    @endif
                    @if (BigDecimal::of($row['discount'])->compareTo(BigDecimal::zero()) > 0)
                        <div>
                            <span>{{ __('reports.consumptions.discount') }}</span>
                            <span>− {{ $row['order']->currency->format($row['discount']) }}</span>
                        </div>
                    @endif
                    <div class="is-total">
                        <span>{{ __('reports.consumptions.total') }}</span>
                        <span>{{ $row['order']->currency->format($row['total']) }}</span>
                    </div>
                </div>
            @endif
        </div>
    @empty
        <p class="center">{{ __('reports.consumptions.empty') }}</p>
    @endforelse

    <div class="day-total">
        <span>{{ __('reports.consumptions.day_total') }}</span>
        <span>
            @forelse ($data['totals'] as $totalRow)
                {{ $totalRow['currency']->format($totalRow['total']) }}@if (! $loop->last) · @endif
            @empty
                {{ $currency->format('0') }}
            @endforelse
        </span>
    </div>

    <div class="report-footer">
        {{ __('reports.consumptions.generated_at') }}: {{ now()->format('d/m/Y H:i') }}
    </div>
</x-print.document>
