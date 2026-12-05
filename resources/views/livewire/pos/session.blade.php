<?php

use App\Models\Category;
use App\Enums\DigitalOrderStatus;
use App\Enums\PrintJobStatus;
use App\Services\PrecheckService;
use App\Models\Precheck;
use App\Models\PrintJob;
use App\Models\Product;
use App\Models\TableSession;
use App\Services\CancellationService;
use App\Services\KitchenService;
use App\Services\PosOrderService;
use App\Services\TableSessionService;
use App\Support\Money;
use App\Support\Quantity;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Redirect;
use function Livewire\Volt\{computed, layout, on, state};

layout('layouts.pos');

state([
    'sessionId' => fn () => request()->route('tableSession'),
    'category' => '',
    'search' => '',
    'activePanel' => 'catalog',
    'selectedProductId' => null,
    'showOptions' => false,
    'quantity' => '1',
    'observation' => '',
    'selectedModifiers' => [],
    'status' => '',
    'statusType' => 'success',
    'transferTarget' => '',
    'mergeTarget' => '',
    'cancelItemId' => null,
    'cancelReason' => '',
    'editItemId' => null,
    'editObservation' => '',
    'editModifiers' => [],
    'showPaymentModal' => false,
    'lastPaymentId' => null,
    'lastPrecheckId' => null,
]);

on([
    'quick-payment-completed' => function (int $paymentId) {
        $this->refreshTicket();
        $this->lastPaymentId = $paymentId;
        $this->showPaymentModal = false;
    },
    'quick-payment-closed' => function () {
        $this->showPaymentModal = false;
    },
]);

$session = computed(function () {
    return TableSession::query()
        ->with(['table', 'opener', 'activeOrders.items.modifiers'])
        ->find($this->sessionId);
});

$order = computed(fn () => $this->session?->activeOrders->first());

// Livewire cachea las propiedades computadas durante la petición: sin esto,
// el ticket se vuelve a dibujar con los datos de antes del cambio.
$refreshTicket = function (): void {
    unset($this->session, $this->order);
};

$openPaymentModal = function (): void {
    Gate::authorize('charge');

    if (! $this->order) {
        return;
    }

    $this->lastPaymentId = null;
    $this->showPaymentModal = true;
};

$closePaymentFromBackdrop = function (): void {
    $this->showPaymentModal = false;
};

$printPrecheck = function (PrecheckService $service) {
    Gate::authorize('print-precheck');

    if (! $this->order) {
        return;
    }

    $precheck = $service->generate($this->order, auth()->user());
    $this->lastPrecheckId = $precheck->id;

    return Redirect::route('cash.precheck.print', $precheck);
};

$reprintPrecheck = function (PrecheckService $service) {
    Gate::authorize('print-precheck');

    if (! $this->lastPrecheckId) {
        return;
    }

    $precheck = Precheck::query()->findOrFail($this->lastPrecheckId);
    $service->reprint($precheck, auth()->user());

    return Redirect::route('cash.precheck.print', ['precheck' => $precheck, 'copy' => 1]);
};

$categories = computed(fn () => Category::query()
    ->with('translations')
    ->where('is_active', true)
    ->orderBy('sort_order')
    ->orderBy('name')
    ->get());

$products = computed(function () {
    return Product::query()
        ->with(['translations', 'modifierGroups'])
        ->where('is_available', true)
        ->when($this->category !== '', fn ($query) => $query->where('category_id', $this->category))
        ->when($this->search !== '', fn ($query) => $query->where(fn ($sub) => $sub
            ->where('name', 'like', '%'.$this->search.'%')
            ->orWhere('menu_code', 'like', '%'.$this->search.'%')))
        ->orderBy('sort_order')
        ->orderBy('name')
        ->get();
});

$product = computed(function () {
    if (! $this->selectedProductId) {
        return null;
    }

    // Los productos sin adicionales ya vienen en el catálogo: evita otra consulta.
    $cached = $this->products->firstWhere('id', $this->selectedProductId);

    if ($cached?->modifierGroups->isEmpty()) {
        return $cached;
    }

    return Product::query()
        ->with(['translations', 'modifierGroups.translations', 'modifierGroups.modifiers.translations'])
        ->find($this->selectedProductId);
});

$editItem = computed(function () {
    if (! $this->editItemId) {
        return null;
    }

    return $this->order?->items->firstWhere('id', $this->editItemId);
});

$editGroups = computed(function () {
    if (! $this->editItem) {
        return collect();
    }

    return Product::query()
        ->with(['modifierGroups.translations', 'modifierGroups.modifiers.translations'])
        ->find($this->editItem->product_id)?->modifierGroups ?? collect();
});

$switchPanel = function (string $panel): void {
    $this->activePanel = in_array($panel, ['ticket', 'catalog'], true) ? $panel : 'catalog';
};

$chooseProduct = function (int $id) {
    $this->selectedProductId = $id;
    $this->quantity = '1';
    $this->observation = '';
    $this->selectedModifiers = [];
    $this->status = '';
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }

    if (! $this->product?->modifierGroups->isNotEmpty()) {
        return $this->addItem(app(PosOrderService::class));
    }

    $this->showOptions = true;
};

$closeOptions = function (): void {
    $this->showOptions = false;
    $this->selectedProductId = null;
    $this->selectedModifiers = [];
};

$toggleModifier = function (int $groupId, int $modifierId): void {
    $group = $this->product?->modifierGroups->firstWhere('id', $groupId);

    if (! $group) {
        return;
    }

    $selected = $this->selectedModifiers[$groupId] ?? [];

    if (in_array($modifierId, $selected, true)) {
        $selected = array_values(array_filter($selected, fn ($id) => (int) $id !== $modifierId));
    } elseif (count($selected) < $group->max_selections) {
        $selected[] = $modifierId;
    } else {
        $this->statusType = 'danger';
        $this->status = __('pos.max_modifiers', [
            'max' => $group->max_selections,
            'group' => $group->translate('name', app()->getLocale()),
        ]);
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }

        return;
    }

    $this->selectedModifiers[$groupId] = $selected;
    $this->status = '';
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
};

$addQuickNote = function (string $key): void {
    $note = __('pos.quick_notes_list.'.$key);

    if ($note === 'pos.quick_notes_list.'.$key) {
        return;
    }

    $this->observation = trim($this->observation.' '.trim($note));
};

$addEditQuickNote = function (string $key): void {
    $note = __('pos.quick_notes_list.'.$key);

    if ($note === 'pos.quick_notes_list.'.$key) {
        return;
    }

    $this->editObservation = trim($this->editObservation.' '.trim($note));
};

$addItem = function (PosOrderService $service) {
    if (! $this->order) {
        $this->statusType = 'danger';
        $this->status = __('pos.errors.session_required');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }

        return;
    }

    try {
        $service->addItem(
            $this->order,
            $this->product,
            $this->quantity,
            collect($this->selectedModifiers)->flatten()->all(),
            $this->observation,
            auth()->user(),
            app()->getLocale(),
        );

        $this->refreshTicket();
        $this->statusType = 'success';
        $this->status = __('pos.add').': '.$this->product->translate('name', app()->getLocale());
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
        $this->closeOptions();
    } catch (\RuntimeException $exception) {
        $this->statusType = 'danger';
        $this->status = $exception->getMessage();
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    }
};

$removeItem = function (int $id, CancellationService $service): void {
    $item = $this->order?->items->firstWhere('id', $id);

    if (! $item) {
        return;
    }

    try {
        $service->cancel($item, '', auth()->user());
        $this->refreshTicket();
        $this->statusType = 'success';
        $this->status = __('refunds.cancelled');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
        $this->cancelItemId = null;
        $this->cancelReason = '';

        if ($this->editItemId === $id) {
            $this->closeEdit();
        }
    } catch (\RuntimeException $exception) {
        $this->statusType = 'danger';
        $this->status = $exception->getMessage();
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    }
};

$startEditItem = function (int $id): void {
    $item = $this->order?->items->firstWhere('id', $id);

    if (! $item || ! $item->status->isDraft()) {
        return;
    }

    $this->editItemId = $id;
    $this->editObservation = (string) ($item->observation ?? '');
    $this->editModifiers = \App\Models\OrderItemModifier::query()
        ->with('modifier')
        ->where('order_item_id', $id)
        ->get()
        ->groupBy(fn ($snapshot) => $snapshot->modifier?->modifier_group_id)
        ->map(fn ($snapshots) => $snapshots->pluck('modifier_id')->all())
        ->all();
    $this->cancelItemId = null;
};

$toggleEditModifier = function (int $groupId, int $modifierId): void {
    $group = $this->editItem?->modifiers->firstWhere('modifier_group_id', $groupId);
    $selected = $this->editModifiers[$groupId] ?? [];

    if (in_array($modifierId, $selected, true)) {
        $selected = array_values(array_filter($selected, fn ($id) => (int) $id !== $modifierId));
    } else {
        $selected[] = $modifierId;
    }

    $this->editModifiers[$groupId] = $selected;
};

$saveEditItem = function (PosOrderService $service): void {
    if (! $this->editItem) {
        return;
    }

    try {
        $service->updateDraftItem(
            $this->editItem,
            collect($this->editModifiers)->flatten()->all(),
            $this->editObservation,
            auth()->user(),
            app()->getLocale(),
        );

        $this->refreshTicket();
        $this->statusType = 'success';
        $this->status = __('pos.item_updated');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
        $this->closeEdit();
    } catch (\RuntimeException $exception) {
        $this->statusType = 'danger';
        $this->status = $exception->getMessage();
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    }
};

$closeEdit = function (): void {
    $this->editItemId = null;
    $this->editObservation = '';
    $this->editModifiers = [];
};

$saveLocalDraft = function () {
    if (! $this->order) {
        return;
    }

    $draft = [
        'id' => (string) Str::uuid(),
        'table' => $this->order->session?->table?->name ?? '—',
        'session_id' => $this->order->table_session_id,
        'created_at' => now()->toIso8601String(),
        'notice' => __('pos.draft_notice'),
        'items' => $this->order->activeItems()->map(fn ($item) => [
            'name' => $item->product_name,
            'quantity' => $item->quantity,
            'observation' => $item->observation,
            'status' => __('pos.item_status.draft'),
        ])->values()->all(),
    ];

    $this->dispatch('lr-save-draft', draft: $draft);
    $this->statusType = 'warning';
    $this->status = __('pos.draft_saved');
};

$clearLocalDrafts = function (): void {
    $this->dispatch('lr-clear-drafts');
    $this->statusType = 'info';
    $this->status = __('pos.clear_drafts');
};

$sendToKitchen = function (KitchenService $service): void {
    if (! $this->order) {
        $this->statusType = 'danger';
        $this->status = __('pos.errors.session_required');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }

        return;
    }

    try {
        $count = $service->send($this->order, auth()->user());
        $this->refreshTicket();

        $failed = PrintJob::query()
            ->where('type', 'kitchen')
            ->whereIn('reference_id', $this->order->kitchenTickets()->pluck('id'))
            ->where('status', PrintJobStatus::Failed)
            ->exists();

        $this->statusType = $failed ? 'warning' : 'success';
        $this->status = $failed
            ? __('pos.kitchen_print_failed')
            : __('kitchen.sent_message', ['count' => $count]);
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    } catch (\RuntimeException $exception) {
        $this->statusType = 'danger';
        $this->status = $exception->getMessage();
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    }
};

$confirmDigital = function (\App\Services\DigitalOrderService $service): void {
    if (! $this->order) {
        return;
    }

    $service->confirm($this->order);
    $this->refreshTicket();
    $this->statusType = 'success';
    $this->status = __('smart_dining.digital_status.confirmed');
    $this->dispatch('toast', message: $this->status, type: 'success');
};

$requestBill = function (TableSessionService $service): void {
    try {
        $service->requestBill($this->session, auth()->user());
        $this->refreshTicket();
        $this->statusType = 'success';
        $this->status = __('dining.actions.request_bill');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    } catch (\RuntimeException $exception) {
        $this->statusType = 'danger';
        $this->status = $exception->getMessage();
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    }
};

$cancelBill = function (TableSessionService $service): void {
    try {
        $service->cancelBillRequest($this->session, auth()->user());
        $this->refreshTicket();
        $this->statusType = 'success';
        $this->status = __('dining.actions.cancel_bill');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    } catch (\RuntimeException $exception) {
        $this->statusType = 'danger';
        $this->status = $exception->getMessage();
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    }
};

$closeTable = function (TableSessionService $service) {
    try {
        $service->close($this->session, auth()->user());

        return Redirect::route('pos.tables')->with('status', __('dining.session_status.closed'));
    } catch (\RuntimeException $exception) {
        $this->statusType = 'danger';
        $this->status = $exception->getMessage();
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    }
};

$transferTable = function (TableSessionService $service): void {
    if (! $this->transferTarget) {
        $this->statusType = 'danger';
        $this->status = __('dining.errors.target_required');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }

        return;
    }

    try {
        $service->transfer($this->session, \App\Models\DiningTable::query()->findOrFail($this->transferTarget), auth()->user());
        $this->refreshTicket();
        $this->statusType = 'success';
        $this->status = __('dining.actions.transfer');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    } catch (\RuntimeException $exception) {
        $this->statusType = 'danger';
        $this->status = $exception->getMessage();
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    }
};

$mergeTable = function (TableSessionService $service): void {
    if (! $this->mergeTarget) {
        $this->statusType = 'danger';
        $this->status = __('dining.errors.target_required');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }

        return;
    }

    try {
        $service->merge($this->session, TableSession::query()->findOrFail($this->mergeTarget), auth()->user());
        $this->refreshTicket();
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

<div>
@if (! $this->session)
    <div class="lr-empty">
        <span class="lr-empty__icon"><i class="bi bi-grid-3x3"></i></span>
        <h3>{{ __('pos.errors.session_required') }}</h3>
        <a class="btn btn-primary btn-lg mt-3" href="{{ route('pos.tables') }}">{{ __('pos.tables_title') }}</a>
    </div>
@else
    @php
        $activeSession = $this->session;
        $activeOrder = $this->order;
        $tableStatus = $activeSession->table->status();
    @endphp

    <div class="lr-pos-tabs">
        <button type="button" class="btn {{ $activePanel === 'ticket' ? 'btn-primary' : 'btn-soft' }}"
            wire:click="switchPanel('ticket')">
            <i class="bi bi-receipt"></i> {{ __('pos.ticket') }}
            @if ($activeOrder && $activeOrder->items->isNotEmpty())
                <span class="badge bg-light text-dark">{{ $activeOrder->items->count() }}</span>
            @endif
        </button>
        <button type="button" class="btn {{ $activePanel === 'catalog' ? 'btn-primary' : 'btn-soft' }}"
            wire:click="switchPanel('catalog')">
            <i class="bi bi-bag"></i> {{ __('pos.catalog') }}
        </button>
    </div>

    @if ($activeOrder)
        @php
            $lastItem = $activeOrder->activeItems()->sortByDesc('added_at')->first();
        @endphp
        <div class="lr-pos-mini-ticket {{ $activePanel === 'ticket' ? 'is-hidden' : '' }}" data-lr-mini-ticket>
            <button type="button" class="lr-pos-mini-ticket__button" wire:click="switchPanel('ticket')">
                <i class="bi bi-receipt"></i>
                <span class="lr-pos-mini-ticket__table">{{ $activeSession->table->name }}</span>
                <span class="lr-pos-mini-ticket__people">{{ $activeSession->guest_count }} {{ __('pos.guests') }}</span>
                <span class="lr-pos-mini-ticket__count">{{ $activeOrder->activeItems()->count() }}</span>
                <strong class="lr-pos-mini-ticket__total">{{ $activeOrder->formattedTotal(app()->getLocale()) }}</strong>
            </button>
            @if ($lastItem)
                <span class="lr-pos-mini-ticket__last" title="{{ __('pos.last_added') }}">
                    <i class="bi bi-clock-history"></i> <x-menu-code :code="$lastItem->menu_code" compact /> {{ $lastItem->product_name }}
                </span>
            @endif
        </div>
    @endif

    <div class="lr-pos-layout">
        <section class="lr-pos-panel {{ $activePanel === 'ticket' ? '' : 'is-hidden' }}">
            <div class="lr-pos-panel__header">
                <div>
                    <h2><i class="bi bi-receipt"></i> {{ __('pos.ticket') }}</h2>
                    <p>
                        {{ __('pos.table') }} {{ $activeSession->table->name }} ·
                        {{ $activeSession->guest_count }} {{ __('pos.guests') }} ·
                        <span class="lr-badge {{ $tableStatus->badgeClass() }}">{{ $tableStatus->label() }}</span>
                    </p>
                </div>
                <span class="lr-badge lr-badge--waiter">{{ $activeSession->opener?->name }}</span>
            </div>

            <div class="lr-pos-panel__body" wire:poll.visible.30s>
                @if (! $activeOrder || $activeOrder->items->isEmpty())
                    <div class="lr-empty">
                        <span class="lr-empty__icon"><i class="bi bi-receipt"></i></span>
                        <h3>{{ __('pos.empty_ticket') }}</h3>
                        <p>{{ __('pos.empty_ticket_hint') }}</p>
                    </div>
                @else
                    @foreach ($activeOrder->activeItems()->sortBy('added_at') as $item)
                        <div class="lr-ticket-line" wire:key="ticket-item-{{ $item->id }}">
                            <div class="lr-ticket-line__top">
                                <div class="lr-ticket-line__name"><x-menu-code :code="$item->menu_code" compact /> {{ Quantity::format($item->quantity) }} × {{ $item->product_name }}</div>
                                <div class="lr-ticket-line__total">{{ $item->formattedTotal(app()->getLocale()) }}</div>
                            </div>
                            <div class="lr-ticket-line__meta">
                                <span><i class="bi bi-clock"></i> {{ $item->added_at->translatedFormat('H:i') }}</span>
                                <span class="lr-badge {{ $item->status->badgeClass() }}">{{ $item->status->label() }}</span>
                                <span>{{ Money::format($item->unit_price, $item->currency) }}</span>
                            </div>
                            @if ($item->modifiers->isNotEmpty())
                                <div class="lr-ticket-line__meta mt-2">
                                    @foreach ($item->modifiers as $modifier)
                                        <span class="lr-badge">
                                            <i class="bi bi-plus"></i> {{ $modifier->modifier_name }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                            @if ($item->observation)
                                <div class="lr-ticket-line__note"><i class="bi bi-chat-left-text"></i> {{ $item->observation }}</div>
                            @endif
                            @can('cancel-order-item')
                                @if ($item->status->isDraft() || $item->status === \App\Enums\OrderItemStatus::Sent)
                                    <div class="lr-ticket-line__actions">
                                        @if ($item->status->isDraft())
                                            <button type="button" class="btn btn-soft btn-sm"
                                                wire:click="startEditItem({{ $item->id }})" title="{{ __('pos.observation_action') }}">
                                                <i class="bi bi-chat-left-text"></i> {{ __('pos.observation_action') }}
                                            </button>
                                            <button type="button" class="btn btn-soft btn-sm"
                                                wire:click="startEditItem({{ $item->id }})" title="{{ __('pos.extras_action') }}">
                                                <i class="bi bi-plus-square"></i> {{ __('pos.extras_action') }}
                                            </button>
                                        @endif
                                        <button type="button" class="btn btn-outline-danger btn-sm"
                                            wire:click="removeItem({{ $item->id }})"
                                            wire:confirm="{{ __('pos.confirm_cancel') }}">
                                            <i class="bi bi-x-circle"></i> {{ __('refunds.cancel_action') }}
                                        </button>
                                    </div>
                                @endif
                            @endcan
                        </div>
                    @endforeach
                @endif

                @if ($this->editItem)
                    <div class="lr-ticket-line lr-ticket-edit" wire:key="edit-panel">
                        <div class="lr-ticket-edit__head">
                            <strong><i class="bi bi-pencil"></i> {{ __('pos.edit_item') }} · {{ $this->editItem->product_name }}</strong>
                            <button type="button" class="lr-icon-btn" wire:click="closeEdit" aria-label="{{ __('common.close') }}">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </div>

                        @foreach ($this->editGroups as $group)
                            <p class="lr-text-small lr-text-muted mb-1 mt-2">
                                {{ $group->translate('name', app()->getLocale()) }}
                                @if ($group->is_required) <span class="text-danger">*</span> @endif
                            </p>
                            <div class="lr-inline">
                                @foreach ($group->modifiers->where('is_available', true) as $modifier)
                                    @php $selected = in_array($modifier->id, $editModifiers[$group->id] ?? [], true); @endphp
                                    <button type="button" class="btn btn-soft btn-sm {{ $selected ? 'border-primary' : '' }}"
                                        wire:click="toggleEditModifier({{ $group->id }}, {{ $modifier->id }})">
                                        <i class="bi {{ $selected ? 'bi-check2-circle' : 'bi-circle' }}"></i>
                                        {{ $modifier->translate('name', app()->getLocale()) }}
                                    </button>
                                @endforeach
                            </div>
                        @endforeach

                        <div class="lr-inline mt-2">
                            @foreach (['no_onion', 'no_spicy', 'extra_spicy', 'sauce_apart', 'no_ice'] as $noteKey)
                                <button type="button" class="btn btn-soft btn-sm" wire:click="addEditQuickNote('{{ $noteKey }}')">
                                    {{ __('pos.quick_notes_list.'.$noteKey) }}
                                </button>
                            @endforeach
                        </div>

                        <textarea class="form-control mt-2" wire:model="editObservation" rows="2"
                            placeholder="{{ __('pos.observation_placeholder') }}"></textarea>

                        <div class="lr-inline mt-2">
                            <button type="button" class="btn btn-primary btn-sm flex-fill" wire:click="saveEditItem">
                                <i class="bi bi-check2"></i> {{ __('common.save') }}
                            </button>
                            <button type="button" class="btn btn-soft btn-sm" wire:click="closeEdit">
                                {{ __('common.cancel') }}
                            </button>
                        </div>
                    </div>
                @endif
            </div>

            <div class="lr-pos-panel__footer">
                <div class="lr-pos-total">
                    <span class="lr-pos-total__label">{{ __('pos.total') }}</span>
                    <strong class="lr-pos-total__value">{{ $activeOrder?->formattedTotal(app()->getLocale()) ?? '—' }}</strong>
                </div>

                @if ($activeOrder?->digital_status === DigitalOrderStatus::PendingConfirmation)
                    <button type="button" class="btn btn-soft w-100" wire:click="confirmDigital">
                        <i class="bi bi-check2-circle"></i> {{ __('smart_dining.confirm_order') }}
                    </button>
                @endif

                <button type="button" class="btn btn-primary btn-lg w-100" wire:click="sendToKitchen" wire:loading.attr="disabled">
                    <span wire:loading.remove><i class="bi bi-printer"></i> {{ __('pos.send_kitchen') }}</span>
                    <span wire:loading>{{ __('common.loading') }}</span>
                </button>

                @can('charge')
                    @if ($activeOrder)
                        <button type="button" class="btn btn-soft w-100" wire:click="openPaymentModal">
                            <i class="bi bi-cash-coin"></i> {{ __('cash.orders.checkout') }}
                        </button>
                        @if ($lastPaymentId)
                            <a href="{{ route('cash.payment.receipt', $lastPaymentId) }}" target="_blank"
                                class="btn btn-soft w-100">
                                <i class="bi bi-printer"></i> {{ __('pos.print_receipt') }}
                            </a>
                        @endif
                    @endif
                @endcan

                @if ($activeOrder)
                    <button type="button" class="btn btn-soft w-100" wire:click="printPrecheck">
                        <i class="bi bi-receipt"></i> {{ __('pos.print_precheck') }}
                    </button>
                @endif

                <div class="lr-pos-actions-row">
                    @if ($activeSession->status === \App\Enums\TableSessionStatus::BillRequested)
                        <button type="button" class="btn btn-soft" wire:click="cancelBill">
                            <i class="bi bi-receipt-x"></i> {{ __('dining.actions.cancel_bill') }}
                        </button>
                    @else
                        <button type="button" class="btn btn-soft" wire:click="requestBill">
                            <i class="bi bi-receipt"></i> {{ __('pos.request_bill') }}
                        </button>
                    @endif
                    <button type="button" class="btn btn-outline-danger" wire:click="closeTable"
                        wire:confirm="{{ __('dining.confirm.close', ['name' => $activeSession->table->name]) }}">
                        <i class="bi bi-box-arrow-right"></i> {{ __('pos.close_session') }}
                    </button>
                </div>

                <details class="lr-pos-quick">
                    <summary>
                        <i class="bi bi-sliders2"></i> {{ __('common.actions') }}
                        <span class="lr-pos-quick__count">{{ __('pos.drafts_count') }}: <strong data-lr-draft-count>0</strong></span>
                        <i class="bi bi-chevron-down lr-pos-quick__chevron"></i>
                    </summary>
                    <div class="lr-pos-quick__body">
                        @if ($lastPrecheckId)
                            <button type="button" class="btn btn-soft w-100" wire:click="reprintPrecheck">
                                <i class="bi bi-arrow-repeat"></i> {{ __('cash.checkout.reprint_precheck') }}
                            </button>
                        @endif

                        <div class="lr-inline">
                            <select class="form-select" wire:model="transferTarget" aria-label="{{ __('dining.actions.transfer') }}">
                                <option value="">{{ __('dining.actions.transfer') }}…</option>
                                @foreach (\App\Models\DiningTable::query()->where('is_active', true)->where('id', '!=', $activeSession->dining_table_id)->orderBy('name')->get() as $candidate)
                                    @if (! $candidate->activeSession()->exists())
                                        <option value="{{ $candidate->id }}">{{ $candidate->name }}</option>
                                    @endif
                                @endforeach
                            </select>
                            <button type="button" class="btn btn-soft lr-pos-quick__confirm" wire:click="transferTable"
                                aria-label="{{ __('common.confirm') }}">
                                <i class="bi bi-check2"></i>
                            </button>
                        </div>

                        <div class="lr-inline">
                            <select class="form-select" wire:model="mergeTarget" aria-label="{{ __('dining.actions.merge') }}">
                                <option value="">{{ __('dining.actions.merge') }}…</option>
                                @foreach (\App\Models\TableSession::query()->whereIn('status', ['open', 'bill_requested'])->where('id', '!=', $activeSession->id)->with('table')->get() as $candidate)
                                    <option value="{{ $candidate->id }}">{{ $candidate->table?->name }} ({{ $candidate->guest_count }})</option>
                                @endforeach
                            </select>
                            <button type="button" class="btn btn-soft lr-pos-quick__confirm" wire:click="mergeTable"
                                aria-label="{{ __('common.confirm') }}">
                                <i class="bi bi-check2"></i>
                            </button>
                        </div>

                        <div class="lr-pos-quick__drafts">
                            <button type="button" class="btn btn-outline-warning" wire:click="saveLocalDraft">
                                <i class="bi bi-cloud-slash"></i> {{ __('pos.local_draft') }}
                            </button>
                            <button type="button" class="btn btn-soft" wire:click="clearLocalDrafts">
                                <i class="bi bi-trash"></i> {{ __('pos.clear_drafts') }}
                            </button>
                        </div>

                        <p class="lr-text-small lr-text-muted mb-0">{{ __('pos.session_notice') }}</p>
                    </div>
                </details>
            </div>
        </section>

        <section class="lr-pos-panel {{ $activePanel === 'catalog' ? '' : 'is-hidden' }}">
            <div class="lr-pos-panel__header">
                <div>
                    <h2><i class="bi bi-bag"></i> {{ __('pos.catalog') }}</h2>
                    <p>{{ $this->products->count() }} {{ __('pos.items') }}</p>
                </div>
                <input type="search" wire:model.live.debounce.300ms="search" class="form-control"
                    style="max-width: 240px" placeholder="{{ __('pos.search_placeholder') }}">
            </div>

            <div class="lr-pos-panel__body">
                <div class="lr-category-chips mb-3">
                    <button type="button" class="lr-chip {{ $category === '' ? 'is-active' : '' }}" wire:click="$set('category', '')">
                        {{ __('pos.all') }}
                    </button>
                    @foreach ($this->categories as $cat)
                        <button type="button" class="lr-chip {{ (string) $category === (string) $cat->id ? 'is-active' : '' }}"
                            wire:click="$set('category', '{{ $cat->id }}')">
                            {{ $cat->translate('name', app()->getLocale()) }}
                        </button>
                    @endforeach
                </div>

                @if ($this->products->isEmpty())
                    <div class="lr-empty">
                        <span class="lr-empty__icon"><i class="bi bi-bag"></i></span>
                        <h3>{{ __('pos.no_products') }}</h3>
                    </div>
                @else
                    <div class="lr-pos-product-grid">
                        @foreach ($this->products as $catalogProduct)
                            <button type="button" class="lr-pos-product-card" wire:click="chooseProduct({{ $catalogProduct->id }})"
                                wire:key="pos-product-{{ $catalogProduct->id }}" wire:loading.attr="disabled"
                                @if ($catalogProduct->modifierGroups->isEmpty())
                                    data-quick-add="{{ __('pos.add').': '.$catalogProduct->translate('name', app()->getLocale()) }}"
                                @endif>
                                <span class="lr-pos-product-card__image">
                                    <x-menu-code :code="$catalogProduct->menu_code" compact />
                                    @if ($catalogProduct->imageUrl())
                                        <img src="{{ $catalogProduct->imageUrl() }}" alt="{{ $catalogProduct->translate('name', app()->getLocale()) }}" loading="lazy">
                                    @else
                                        <i class="bi bi-image"></i><br>{{ __('pos.no_image') }}
                                    @endif
                                </span>
                                <span class="lr-pos-product-card__name">{{ $catalogProduct->translate('name', app()->getLocale()) }}</span>
                                <span class="lr-pos-product-card__price">{{ $catalogProduct->formattedPrice(null, app()->getLocale()) }}</span>
                                @if ($catalogProduct->modifierGroups->isNotEmpty())
                                    <span class="lr-badge"><i class="bi bi-plus-square"></i> {{ $catalogProduct->modifierGroups->count() }}</span>
                                @endif
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            @if ($showOptions && $this->product)
                @php $selectedProduct = $this->product; @endphp
                <div class="lr-pos-options" wire:key="options-{{ $selectedProduct->id }}">
                    <div class="lr-pos-options__sheet">
                        <div class="lr-pos-options__header">
                            <div>
                                <h3>{{ $selectedProduct->translate('name', app()->getLocale()) }}</h3>
                                <p class="lr-text-muted lr-text-small mb-0">
                                    {{ $selectedProduct->formattedPrice(null, app()->getLocale()) }}
                                </p>
                            </div>
                            <button type="button" class="lr-icon-btn" wire:click="closeOptions" aria-label="{{ __('common.close') }}">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </div>

                        @foreach ($selectedProduct->modifierGroups as $group)
                            <div class="lr-pos-option-group">
                                <span class="lr-pos-option-group__title">
                                    {{ $group->translate('name', app()->getLocale()) }}
                                    @if ($group->is_required)
                                        <span class="text-danger">*</span>
                                    @endif
                                </span>
                                <div>
                                    @foreach ($group->modifiers->where('is_available', true) as $modifier)
                                        @php
                                            $selected = in_array($modifier->id, $selectedModifiers[$group->id] ?? [], true);
                                        @endphp
                                        <button type="button" class="lr-pos-option {{ $selected ? 'is-selected' : '' }}"
                                            wire:click="toggleModifier({{ $group->id }}, {{ $modifier->id }})">
                                            <i class="bi {{ $selected ? 'bi-check2-circle' : 'bi-circle' }}"></i>
                                            {{ $modifier->translate('name', app()->getLocale()) }}
                                            @if ($modifier->price_adjustment !== '0.0000')
                                                <span class="lr-text-small">+{{ \App\Enums\Currency::from($selectedProduct->currency->value)->format($modifier->price_adjustment, app()->getLocale()) }}</span>
                                            @endif
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach

                        <div class="lr-pos-option-group">
                            <span class="lr-pos-option-group__title">{{ __('pos.quantity') }}</span>
                            <div class="lr-pos-stepper">
                                <button type="button" class="btn btn-soft"
                                    wire:click="$set('quantity', '{{ max(1, (int) $quantity - 1) }}')">−</button>
                                <span class="lr-pos-stepper__value">{{ Quantity::format($quantity) }}</span>
                                <button type="button" class="btn btn-soft"
                                    wire:click="$set('quantity', '{{ (int) $quantity + 1 }}')">+</button>
                            </div>
                        </div>

                        <div class="lr-pos-option-group">
                            <span class="lr-pos-option-group__title">{{ __('pos.quick_notes') }}</span>
                            @foreach (['no_onion', 'no_spicy', 'extra_spicy', 'sauce_apart', 'no_ice'] as $noteKey)
                                <button type="button" class="lr-pos-option" wire:click="addQuickNote('{{ $noteKey }}')">
                                    {{ __('pos.quick_notes_list.'.$noteKey) }}
                                </button>
                            @endforeach
                            <textarea class="form-control mt-2" wire:model="observation" rows="2"
                                placeholder="{{ __('pos.observation_placeholder') }}"></textarea>
                        </div>

                        <button type="button" class="btn btn-primary btn-lg w-100" wire:click="addItem">
                            <i class="bi bi-plus-lg"></i> {{ __('pos.add') }}
                            {{ $selectedProduct->formattedPrice(null, app()->getLocale()) }}
                        </button>
                    </div>
                </div>
            @endif
        </section>
    </div>

    @if ($showPaymentModal && $activeOrder)
        <div class="lr-modal-backdrop" wire:click="closePaymentFromBackdrop">
            <div class="lr-modal lr-modal--payment" role="dialog" aria-modal="true"
                aria-label="{{ __('pos.quick_payment') }}" wire:click.stop>
                @livewire('pos.quick-payment', ['orderId' => $activeOrder->id])
            </div>
        </div>
    @endif
@endif
</div>
