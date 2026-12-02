@php
    use App\Services\PrintTextService;

    $labels = app(PrintTextService::class);
    $stationName = $ticket->station
        ? $labels->combine($ticket->station->translate('name', 'es'), $ticket->station->translate('name', 'ko'))
        : '';
@endphp

<x-print.document :settings="$settings" :title="__('kitchen.labels.print_title').' · '.$ticket->code" :copy="$copy">
    <x-slot:styles>
        .print-header {
            text-align: center;
            border-bottom: 1px dashed #14110d;
            padding-bottom: 6px;
            margin-bottom: 8px;
        }
        .print-header__name { font-size: 1.25em; font-weight: 800; text-transform: uppercase; }
        .print-header__meta { margin-top: 3px; font-size: .9em; }
        .print-info { display: grid; grid-template-columns: 1fr 1fr; gap: 3px 8px; margin-bottom: 8px; font-size: .92em; }
        .print-info strong { font-weight: 800; }
        .print-item { padding: 6px 0; border-top: 1px dashed #b9b2a8; }
        .print-item__name { font-size: 1.08em; font-weight: 800; overflow-wrap: anywhere; }
        .print-item__detail { margin-top: 2px; font-size: .9em; overflow-wrap: anywhere; }
        .print-footer { margin-top: 10px; padding-top: 6px; border-top: 1px dashed #14110d; text-align: center; font-size: .9em; }
    </x-slot:styles>

    <div class="print-header">
        <div class="print-header__name">{{ $restaurant->commercial_name }}</div>
        @if (($settings['address'] ?? false) && $restaurant->address)
            <div class="print-header__meta">{{ $restaurant->address }}</div>
        @endif
        @if (($settings['phone'] ?? false) && $restaurant->phone)
            <div class="print-header__meta">{{ $restaurant->phone }}</div>
        @endif
        <div class="print-header__meta">{{ $labels->label('kitchen.labels.print_title') }} · {{ $stationName }}</div>
    </div>

    <div class="print-info">
        <span><strong>{{ $labels->label('kitchen.labels.code') }}:</strong> {{ $ticket->code }}</span>
        <span><strong>{{ $labels->label('kitchen.labels.table') }}:</strong> {{ $ticket->order->session?->table?->name ?? '—' }}</span>
        <span><strong>{{ $labels->label('kitchen.labels.guests') }}:</strong> {{ $ticket->order->session?->guest_count ?? '—' }}</span>
        <span><strong>{{ $labels->label('kitchen.labels.sent_at') }}:</strong> {{ $ticket->sent_at->translatedFormat('d/m H:i') }}</span>
        <span><strong>{{ $labels->label('pos.waiter') }}:</strong> {{ $ticket->creator->name }}</span>
        @if ($copy)
            <span><strong>{{ $labels->label('kitchen.labels.reprint_count') }}:</strong> {{ $ticket->reprint_count }}</span>
        @endif
    </div>

    @foreach ($ticket->items as $item)
        <div class="print-item">
            <div class="print-item__name">{{ $labels->menuCode($item->menu_code) }} {{ \App\Support\Quantity::format($item->quantity) }} × {{ $labels->product($item) }}</div>
            @foreach ($item->modifiersList() as $modifier)
                <div class="print-item__detail">+ {{ $labels->modifier($modifier['id'] ?? null, (string) ($modifier['name'] ?? '')) }}</div>
            @endforeach
            @if ($item->observation)
                <div class="print-item__detail">※ {{ $item->observation }}</div>
            @endif
        </div>
    @endforeach

    <div class="print-footer">{{ $labels->label('kitchen.labels.precheck_notice') }}</div>
</x-print.document>
