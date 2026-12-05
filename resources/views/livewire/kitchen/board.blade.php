<?php

use App\Enums\KitchenTicketStatus;
use App\Models\KitchenStation;
use App\Models\KitchenTicket;
use App\Services\KitchenService;
use App\Support\Quantity;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Redirect;
use function Livewire\Volt\{computed, layout, state};

layout('layouts.admin');

state([
    'stationFilter' => '',
    'status' => '',
    'statusType' => 'success',
]);

$stations = computed(fn () => KitchenStation::query()->with('translations')->where('is_active', true)->orderBy('sort_order')->get());

$tickets = computed(function () {
    return KitchenTicket::query()
        ->with(['order.session.table', 'station', 'items.orderItem'])
        ->when($this->stationFilter !== '', fn ($query) => $query->where('kitchen_station_id', $this->stationFilter))
        ->whereNotIn('status', [KitchenTicketStatus::Delivered->value, KitchenTicketStatus::Cancelled->value])
        ->orderBy('sent_at')
        ->get();
});

$advance = function (int $id, string $target, KitchenService $service): void {
    Gate::authorize('manage-kitchen');

    try {
        $ticket = KitchenTicket::query()->findOrFail($id);
        $service->advance($ticket, KitchenTicketStatus::from($target), auth()->user());
        $this->statusType = 'success';
        $this->status = __('kitchen.ticket_status.'.$target);
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    } catch (\RuntimeException $exception) {
        $this->statusType = 'danger';
        $this->status = $exception->getMessage();
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    }
};

$openPrint = function (int $id) {
    Gate::authorize('manage-kitchen');

    return Redirect::route('kitchen.ticket.print', ['kitchenTicket' => $id]);
};

$reprint = function (int $id, KitchenService $service) {
    Gate::authorize('manage-kitchen');

    $ticket = KitchenTicket::query()->findOrFail($id);
    $ticket = $service->reprint($ticket, auth()->user());

    // Sale directo a la impresora de cocina; sólo se abre el navegador
    // si no hay una impresora de red/bridge que lo haya resuelto.
    if ($ticket->print_status === \App\Enums\PrintStatus::Printed) {
        $this->dispatch('toast', message: __('kitchen.labels.print_sent_direct'), type: 'success');

        return;
    }

    if ($ticket->print_status === \App\Enums\PrintStatus::Failed) {
        $this->dispatch('toast', message: __('kitchen.labels.print_failure_hint'), type: 'warning');

        return;
    }

    return Redirect::route('kitchen.ticket.print', ['kitchenTicket' => $id, 'copy' => 1]);
};

$confirmPrint = function (int $id, KitchenService $service): void {
    Gate::authorize('manage-kitchen');

    $ticket = KitchenTicket::query()->findOrFail($id);
    $service->confirmPrint($ticket, auth()->user());
    $this->statusType = 'success';
    $this->status = __('kitchen.print_status.printed');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
};

$failPrint = function (int $id, KitchenService $service): void {
    Gate::authorize('manage-kitchen');

    $ticket = KitchenTicket::query()->findOrFail($id);
    $service->failPrint($ticket, null, auth()->user());
    $this->statusType = 'warning';
    $this->status = __('kitchen.labels.print_failure_hint');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
};

?>

<div class="lr-kds" wire:poll.visible.10s>
    <div class="lr-page-header">
        <div>
            <span class="lr-eyebrow">{{ __('navigation.kitchen') }}</span>
            <h2>{{ __('kitchen.title') }}</h2>
            <p>{{ __('kitchen.subtitle') }}</p>
        </div>
        <span class="lr-badge lr-badge--active fs-6">
            <i class="bi bi-bell"></i> {{ $this->tickets->where('status', KitchenTicketStatus::Pending)->count() }}
            {{ __('kitchen.columns.pending') }}
        </span>
    </div>


    <p class="lr-text-small lr-text-muted">{{ __('kitchen.labels.print_instructions') }}</p>

    <div class="lr-category-chips mb-4">
        <button type="button" class="lr-chip {{ $stationFilter === '' ? 'is-active' : '' }}" wire:click="$set('stationFilter', '')">
            {{ __('pos.all') }}
        </button>
        @foreach ($this->stations as $station)
            <button type="button" class="lr-chip {{ (string) $stationFilter === (string) $station->id ? 'is-active' : '' }}"
                wire:click="$set('stationFilter', '{{ $station->id }}')">
                {{ $station->translate('name') }}
            </button>
        @endforeach
    </div>

    <div class="lr-kds-columns">
        @foreach (['pending' => KitchenTicketStatus::Pending, 'preparing' => KitchenTicketStatus::Preparing, 'ready' => KitchenTicketStatus::Ready] as $column => $statusEnum)
            <section class="lr-kds-column">
                <header class="lr-kds-column__header">
                    <h3><i class="bi {{ $statusEnum->icon() }}"></i> {{ __('kitchen.columns.'.$column) }}</h3>
                    <span class="lr-badge">{{ $this->tickets->where('status', $statusEnum)->count() }}</span>
                </header>

                <div class="lr-kds-column__body">
                    @forelse ($this->tickets->where('status', $statusEnum) as $ticket)
                        @php
                            $session = $ticket->order->session;
                            $table = $session?->table;
                        @endphp
                        <article class="lr-kds-card {{ $ticket->isNew() ? 'is-new' : '' }}" wire:key="kds-{{ $ticket->id }}">
                            <div class="lr-kds-card__header">
                                <div>
                                    <span class="lr-kds-card__code">{{ $ticket->code }}</span>
                                    @if ($ticket->isNew())
                                        <span class="lr-badge lr-badge--manager">{{ __('kitchen.labels.new_badge') }}</span>
                                    @endif
                                </div>
                                <span class="lr-badge {{ $ticket->print_status->badgeClass() }}">
                                    <i class="bi {{ $ticket->print_status->icon() }}"></i>
                                    {{ $ticket->print_status->label() }}
                                </span>
                            </div>

                            <div class="lr-kds-card__meta">
                                <span><i class="bi bi-grid-3x3"></i> {{ $table?->name ?? '—' }}</span>
                                <span><i class="bi bi-people"></i> {{ $session?->guest_count ?? '—' }}</span>
                                <span><i class="bi bi-clock"></i> {{ $ticket->sent_at->translatedFormat('H:i') }}</span>
                            </div>

                            <ul class="lr-kds-items">
                                @foreach ($ticket->items as $item)
                                    <li>
                                        <strong><x-menu-code :code="$item->menu_code" compact /> {{ Quantity::format($item->quantity) }} × {{ $item->product_name }}</strong>
                                        @if ($item->orderItem?->status->isCancelled())
                                            <span class="lr-badge lr-badge--inactive">{{ __('refunds.status.cancelled') }}</span>
                                        @endif
                                        @if ($item->modifiersList())
                                            <div class="lr-text-small">
                                                @foreach ($item->modifiersList() as $modifier)
                                                    <span class="lr-badge">+ {{ $modifier['name'] }}</span>
                                                @endforeach
                                            </div>
                                        @endif
                                        @if ($item->observation)
                                            <div class="lr-text-small lr-text-danger">{{ $item->observation }}</div>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>

                            @if ($ticket->reprint_count > 0)
                                <p class="lr-text-small lr-text-muted mb-1">
                                    {{ __('kitchen.labels.reprint_count') }}: {{ $ticket->reprint_count }}
                                </p>
                            @endif
                            @if ($ticket->print_error)
                                <p class="lr-text-small lr-text-danger mb-1">
                                    {{ __('kitchen.labels.print_error') }}: {{ $ticket->print_error }}
                                </p>
                            @endif

                            @can('manage-kitchen')
                                <div class="lr-kds-card__actions">
                                    @if ($ticket->status === KitchenTicketStatus::Pending)
                                        <button type="button" class="btn btn-primary btn-lg"
                                            wire:click="advance({{ $ticket->id }}, 'preparing')">
                                            <i class="bi bi-fire"></i> {{ __('kitchen.actions.start_preparing') }}
                                        </button>
                                    @elseif ($ticket->status === KitchenTicketStatus::Preparing)
                                        <button type="button" class="btn btn-success btn-lg"
                                            wire:click="advance({{ $ticket->id }}, 'ready')">
                                            <i class="bi bi-check2-circle"></i> {{ __('kitchen.actions.mark_ready') }}
                                        </button>
                                    @else
                                        <button type="button" class="btn btn-dark btn-lg"
                                            wire:click="advance({{ $ticket->id }}, 'delivered')">
                                            <i class="bi bi-check-all"></i> {{ __('kitchen.actions.deliver') }}
                                        </button>
                                    @endif

                                    <button type="button" class="btn btn-soft" wire:click="openPrint({{ $ticket->id }})">
                                        <i class="bi bi-printer"></i> {{ __('kitchen.actions.print') }}
                                    </button>
                                    <button type="button" class="btn btn-soft" wire:click="reprint({{ $ticket->id }})">
                                        <i class="bi bi-arrow-repeat"></i> {{ __('kitchen.actions.reprint') }}
                                    </button>
                                    <button type="button" class="btn btn-outline-success"
                                        wire:click="confirmPrint({{ $ticket->id }})"
                                        wire:confirm="{{ __('kitchen.labels.confirm_print_question') }}">
                                        <i class="bi bi-printer-check"></i> {{ __('kitchen.actions.confirm_print') }}
                                    </button>
                                    <button type="button" class="btn btn-outline-danger"
                                        wire:click="failPrint({{ $ticket->id }})"
                                        wire:confirm="{{ __('kitchen.labels.failure_question') }}">
                                        <i class="bi bi-printer-x"></i> {{ __('kitchen.actions.print_failed') }}
                                    </button>
                                </div>
                            @endcan
                        </article>
                    @empty
                        <div class="lr-empty">
                            <span class="lr-empty__icon"><i class="bi bi-inbox"></i></span>
                            <p>{{ __('kitchen.labels.no_tickets') }}</p>
                            <p class="lr-text-small">{{ __('kitchen.labels.empty_hint') }}</p>
                        </div>
                    @endforelse
                </div>
            </section>
        @endforeach
    </div>

    <p class="lr-text-small lr-text-muted mt-3">{{ __('kitchen.labels.print_success_hint') }}</p>
</div>
