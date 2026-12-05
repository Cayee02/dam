<?php

use App\Enums\ServiceRequestStatus;
use App\Models\DiningArea;
use App\Models\DiningTable;
use App\Models\ServiceRequest;
use App\Services\TableSessionService;
use Illuminate\Support\Facades\Redirect;
use function Livewire\Volt\{computed, layout, state};

layout('layouts.pos');

state([
    'areaFilter' => '',
    'openingTableId' => null,
    'guests' => 1,
    'confirmOverCapacity' => false,
    'transferSessionId' => null,
    'transferTarget' => '',
    'mergeSessionId' => null,
    'status' => '',
    'statusType' => 'success',
]);

$areas = computed(fn () => DiningArea::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get());

// Una sola consulta para toda la grilla en vez de una por mesa.
$tableSessionsWithPendingRequests = computed(fn () => ServiceRequest::query()
    ->where('status', ServiceRequestStatus::Pending)
    ->pluck('table_session_id')
    ->all());

$tables = computed(function () {
    return DiningTable::query()
        ->with(['area', 'activeSession.activeOrders.items.modifiers'])
        ->where('is_active', true)
        ->when($this->areaFilter !== '', fn ($query) => $query->where('dining_area_id', $this->areaFilter))
        ->orderBy('sort_order')
        ->orderBy('name')
        ->get();
});

$openingTable = computed(fn () => $this->openingTableId
    ? DiningTable::query()->find($this->openingTableId)
    : null);

$startOpen = function (int $id): void {
    $table = DiningTable::query()->findOrFail($id);

    $this->openingTableId = $table->id;
    $this->guests = min(2, $table->capacity);
    $this->confirmOverCapacity = false;
    $this->status = '';
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    $this->transferSessionId = null;
    $this->mergeSessionId = null;
};

$cancelOpen = function (): void {
    $this->openingTableId = null;
    $this->status = '';
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
};

$confirmOpen = function (TableSessionService $service) {
    $table = DiningTable::query()->findOrFail($this->openingTableId);

    if ($this->guests < 1) {
        $this->statusType = 'danger';
        $this->status = __('dining.errors.guests_required');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }

        return;
    }

    if ($this->guests > $table->capacity && ! $this->confirmOverCapacity) {
        $this->statusType = 'danger';
        $this->status = __('dining.errors.over_capacity', ['capacity' => $table->capacity]);
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }

        return;
    }

    try {
        $session = $service->open(
            $table,
            (int) $this->guests,
            auth()->user(),
            (bool) $this->confirmOverCapacity,
        );

        return Redirect::route('pos.session', $session->id);
    } catch (\RuntimeException $exception) {
        $this->statusType = 'danger';
        $this->status = $exception->getMessage();
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    }
};

$openTicket = function (int $sessionId) {
    return Redirect::route('pos.session', $sessionId);
};

$requestBill = function (int $sessionId, TableSessionService $service): void {
    $session = \App\Models\TableSession::query()->findOrFail($sessionId);

    try {
        $service->requestBill($session, auth()->user());
        $this->statusType = 'success';
        $this->status = __('dining.actions.request_bill');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    } catch (\RuntimeException $exception) {
        $this->statusType = 'danger';
        $this->status = $exception->getMessage();
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    }
};

$closeTable = function (int $sessionId, TableSessionService $service): void {
    $session = \App\Models\TableSession::query()->findOrFail($sessionId);

    try {
        $service->close($session, auth()->user());
        $this->statusType = 'success';
        $this->status = __('dining.session_status.closed');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    } catch (\RuntimeException $exception) {
        $this->statusType = 'danger';
        $this->status = $exception->getMessage();
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    }
};

$startTransfer = function (int $sessionId): void {
    $this->transferSessionId = $sessionId;
    $this->transferTarget = '';
    $this->mergeSessionId = null;
    $this->status = '';
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
};

$transfer = function (TableSessionService $service): void {
    if (! $this->transferTarget) {
        $this->statusType = 'danger';
        $this->status = __('dining.errors.target_required');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }

        return;
    }

    $session = \App\Models\TableSession::query()->findOrFail($this->transferSessionId);
    $target = DiningTable::query()->findOrFail($this->transferTarget);

    try {
        $service->transfer($session, $target, auth()->user());
        $this->transferSessionId = null;
        $this->statusType = 'success';
        $this->status = __('dining.actions.transfer');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    } catch (\RuntimeException $exception) {
        $this->statusType = 'danger';
        $this->status = $exception->getMessage();
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    }
};

$startMerge = function (int $sessionId): void {
    $this->mergeSessionId = $this->mergeSessionId === $sessionId ? null : $sessionId;
    $this->transferSessionId = null;
    $this->status = '';
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
};

$mergeInto = function (int $targetSessionId, TableSessionService $service): void {
    $source = \App\Models\TableSession::query()->findOrFail($this->mergeSessionId);
    $target = \App\Models\TableSession::query()->findOrFail($targetSessionId);

    try {
        $service->merge($source, $target, auth()->user());
        $this->mergeSessionId = null;
        $this->statusType = 'success';
        $this->status = __('dining.actions.merge');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    } catch (\RuntimeException $exception) {
        $this->statusType = 'danger';
        $this->status = $exception->getMessage();
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    }
};

?>

<div class="d-grid gap-3" wire:poll.visible.20s>
    <div class="lr-page-header mb-0">
        <div>
            <span class="lr-eyebrow">{{ __('navigation.pos') }}</span>
            <h2>{{ __('pos.tables_title') }}</h2>
            <p>{{ __('pos.tables_subtitle') }}</p>
        </div>
    </div>


    @if ($this->openingTable)
        <section class="lr-card">
            <div class="lr-card__header">
                <div>
                    <h3>{{ __('dining.actions.open') }} · {{ $this->openingTable->name }}</h3>
                    <p>{{ __('dining.fields.area') }}: {{ $this->openingTable->area->name }} · {{ __('dining.fields.capacity') }}: {{ $this->openingTable->capacity }}</p>
                </div>
                <button type="button" class="btn btn-soft btn-sm" wire:click="cancelOpen">
                    <i class="bi bi-x-lg"></i> {{ __('common.cancel') }}
                </button>
            </div>
            <div class="lr-card__body">
                <form wire:submit="confirmOpen" class="lr-form-grid">
                    <div>
                        <label class="form-label" for="open-guests">{{ __('dining.fields.guests') }}</label>
                        <div class="lr-pos-stepper">
                            <button type="button" class="btn btn-soft" wire:click="$set('guests', {{ max(1, $guests - 1) }})">−</button>
                            <span class="lr-pos-stepper__value">{{ $guests }}</span>
                            <button type="button" class="btn btn-soft" wire:click="$set('guests', {{ $guests + 1 }})">+</button>
                        </div>
                    </div>
                    <div class="d-flex align-items-end">
                        <button type="submit" class="btn btn-primary btn-lg w-100">
                            <i class="bi bi-door-open"></i> {{ __('dining.actions.open') }}
                        </button>
                    </div>
                    @if ($guests > $this->openingTable->capacity)
                        <div class="is-full">
                            <div class="form-check">
                                <input id="over-capacity" class="form-check-input" type="checkbox" wire:model="confirmOverCapacity">
                                <label class="form-check-label" for="over-capacity">
                                    {{ __('dining.confirm.open_over_capacity', ['capacity' => $this->openingTable->capacity, 'guests' => $guests]) }}
                                </label>
                            </div>
                        </div>
                    @endif
                </form>
            </div>
        </section>
    @endif

    @php
        $freeCount = $this->tables->filter(fn ($item) => $item->status()->value === 'free')->count();
        $occupiedCount = $this->tables->filter(fn ($item) => $item->status()->value === 'occupied')->count();
        $billCount = $this->tables->filter(fn ($item) => $item->status()->value === 'bill_requested')->count();
    @endphp

    <section class="lr-pos-summary">
        <div class="lr-pos-summary__item">
            <span class="lr-pos-summary__icon lr-badge--active"><i class="bi bi-check2-circle"></i></span>
            <div>
                <div class="lr-pos-summary__value">{{ $freeCount }}</div>
                <div class="lr-pos-summary__label">{{ __('dining.table_status.free') }}</div>
            </div>
        </div>
        <div class="lr-pos-summary__item">
            <span class="lr-pos-summary__icon"><i class="bi bi-person-fill"></i></span>
            <div>
                <div class="lr-pos-summary__value">{{ $occupiedCount }}</div>
                <div class="lr-pos-summary__label">{{ __('dining.table_status.occupied') }}</div>
            </div>
        </div>
        <div class="lr-pos-summary__item">
            <span class="lr-pos-summary__icon"><i class="bi bi-receipt"></i></span>
            <div>
                <div class="lr-pos-summary__value">{{ $billCount }}</div>
                <div class="lr-pos-summary__label">{{ __('dining.table_status.bill_requested') }}</div>
            </div>
        </div>
    </section>

    <div class="lr-category-chips">
        <button type="button" class="lr-chip {{ $areaFilter === '' ? 'is-active' : '' }}" wire:click="$set('areaFilter', '')">
            {{ __('pos.all') }}
        </button>
        @foreach ($this->areas as $area)
            <button type="button" class="lr-chip {{ (string) $areaFilter === (string) $area->id ? 'is-active' : '' }}"
                wire:click="$set('areaFilter', '{{ $area->id }}')">
                {{ $area->name }}
            </button>
        @endforeach
    </div>

    <div class="lr-table-grid-pos">
        @foreach ($this->tables as $table)
            @php
                $status = $table->status();
                $session = $table->activeSession;
                $order = $session?->activeOrders->first();
            @endphp
            <article class="lr-table-card lr-table-card--{{ $status->value }}" wire:key="pos-table-{{ $table->id }}">
                <div class="lr-table-card__top">
                    <span class="lr-table-card__number">{{ $table->name }}</span>
                    <span class="lr-badge {{ $status->badgeClass() }}">
                        <i class="bi {{ $status->icon() }}"></i> {{ $status->label() }}
                    </span>
                    @if ($session && in_array($session->id, $this->tableSessionsWithPendingRequests, true))
                        <span class="lr-badge lr-badge--danger">
                            <i class="bi bi-bell"></i> {{ __('service_requests.status.pending') }}
                        </span>
                    @endif
                </div>

                <div class="lr-table-card__meta">
                    <span><i class="bi bi-people"></i> {{ $table->capacity }}</span>
                    <span><i class="bi bi-grid-3x3"></i> {{ $table->area->name }}</span>
                </div>

                @if ($session)
                    <div class="lr-table-card__meta">
                        <span><i class="bi bi-person-fill"></i> {{ $session->guest_count }}</span>
                        <span><i class="bi bi-clock"></i> {{ $session->opened_at->translatedFormat('H:i') }}</span>
                        @if ($order)
                            <span class="fw-bold">{{ $order->formattedTotal(app()->getLocale()) }}</span>
                        @endif
                    </div>
                @endif

                <div class="lr-table-card__actions">
                    @if (! $session)
                        <button type="button" class="btn btn-primary btn-lg w-100 lr-table-card__primary" wire:click="startOpen({{ $table->id }})">
                            <i class="bi bi-plus-lg"></i> {{ __('dining.actions.open') }}
                        </button>
                    @else
                        <button type="button" class="btn btn-primary btn-lg w-100 lr-table-card__primary" wire:click="openTicket({{ $session->id }})">
                            <i class="bi bi-receipt"></i> {{ __('dining.actions.view_ticket') }}
                        </button>
                        <div class="lr-table-card__tools">
                            <button type="button" class="btn btn-soft" wire:click="requestBill({{ $session->id }})"
                                aria-label="{{ __('dining.actions.request_bill') }}" title="{{ __('dining.actions.request_bill') }}">
                                <i class="bi bi-printer"></i>
                            </button>
                            <button type="button" class="btn btn-outline-danger" wire:click="closeTable({{ $session->id }})"
                                wire:confirm="{{ __('dining.confirm.close', ['name' => $table->name]) }}"
                                aria-label="{{ __('dining.actions.close') }}" title="{{ __('dining.actions.close') }}">
                                <i class="bi bi-x-lg"></i>
                            </button>
                            <button type="button" class="btn btn-soft" wire:click="startTransfer({{ $session->id }})"
                                aria-label="{{ __('dining.actions.transfer') }}" title="{{ __('dining.actions.transfer') }}">
                                <i class="bi bi-arrow-left-right"></i>
                            </button>
                            <button type="button" class="btn btn-soft" wire:click="startMerge({{ $session->id }})"
                                aria-label="{{ __('dining.actions.merge') }}" title="{{ __('dining.actions.merge') }}">
                                <i class="bi bi-arrows-angle-contract"></i>
                            </button>
                        </div>

                        @if ($transferSessionId === $session->id)
                            <div class="w-100">
                                <label class="form-label lr-text-small">{{ __('dining.actions.transfer') }}</label>
                                <div class="lr-inline">
                                    <select class="form-select form-select-sm" wire:model="transferTarget">
                                        <option value="">—</option>
                                        @foreach ($this->tables as $candidate)
                                            @if (! $candidate->activeSession && $candidate->id !== $table->id)
                                                <option value="{{ $candidate->id }}">{{ $candidate->name }}</option>
                                            @endif
                                        @endforeach
                                    </select>
                                    <button type="button" class="btn btn-primary btn-sm" wire:click="transfer">
                                        {{ __('common.confirm') }}
                                    </button>
                                </div>
                            </div>
                        @endif

                        @if ($mergeSessionId === $session->id)
                            @php
                                $mergeCandidates = $this->tables->filter(
                                    fn ($candidate) => $candidate->activeSession && $candidate->id !== $table->id
                                );
                            @endphp
                            <div class="lr-merge-picker w-100">
                                <p class="lr-text-small lr-text-muted mb-2">
                                    {{ __('dining.merge.pick_target', ['name' => $table->name]) }}
                                </p>
                                @if ($mergeCandidates->isEmpty())
                                    <p class="lr-text-small lr-text-muted mb-0">
                                        <i class="bi bi-info-circle"></i> {{ __('dining.merge.no_candidates') }}
                                    </p>
                                @else
                                    <div class="lr-merge-picker__list">
                                        @foreach ($mergeCandidates as $candidate)
                                            <button type="button" class="lr-merge-picker__option"
                                                wire:click="mergeInto({{ $candidate->activeSession->id }})"
                                                wire:confirm="{{ __('dining.confirm.merge', ['source' => $table->name, 'target' => $candidate->name]) }}">
                                                <span class="lr-merge-picker__name">{{ $candidate->name }}</span>
                                                <span class="lr-merge-picker__meta">
                                                    <i class="bi bi-person-fill"></i> {{ $candidate->activeSession->guest_count }}
                                                    · {{ $candidate->area->name }}
                                                </span>
                                                <i class="bi bi-chevron-right lr-merge-picker__arrow"></i>
                                            </button>
                                        @endforeach
                                    </div>
                                @endif
                                <button type="button" class="btn btn-soft btn-sm mt-2" wire:click="startMerge({{ $session->id }})">
                                    {{ __('common.cancel') }}
                                </button>
                            </div>
                        @endif
                    @endif
                </div>
            </article>
        @endforeach
    </div>
</div>
