<?php

use App\Enums\ChargeType;
use App\Enums\Currency;
use App\Enums\OrderItemStatus;
use App\Enums\PaymentMethodType;
use App\Enums\SplitMode;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Precheck;
use App\Services\CashSessionService;
use App\Services\CurrencyService;
use App\Services\DiscountService;
use App\Services\PaymentService;
use App\Services\PrecheckService;
use App\Support\Quantity;
use App\Services\RefundService;
use App\Services\SplitService;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Str;
use function Livewire\Volt\{computed, layout, state};

layout('layouts.admin');

state([
    'orderId' => fn () => request()->route('order'),
    'methodId' => null,
    'amount' => '',
    'currency' => 'PYG',
    'cashAmounts' => ['PYG' => '', 'USD' => '', 'BRL' => ''],
    'reference' => '',
    'receivedAmount' => '',
    'guestNumber' => '',
    'idempotencyKey' => fn () => (string) Str::uuid(),
    'status' => '',
    'statusType' => 'success',
    'showSplit' => false,
    'splitMode' => 'none',
    'assignments' => [],
    'manualAmounts' => [],
    'splitRows' => [],
    'lastPaymentId' => null,
    'returnItemId' => null,
    'returnReason' => '',
    'showDiscount' => false,
    'discountType' => 'percentage',
    'discountValue' => '',
    'discountReason' => '',
]);

$order = computed(fn () => Order::query()
    ->with([
        'session.table',
        'items.modifiers',
        'payments.method.translations',
        'payments.refunds',
        'prechecks',
        'splits',
    ])
    ->find($this->orderId));

$methods = computed(fn () => PaymentMethod::query()->active()->with('translations')->orderBy('sort_order')->get());

$equivalents = computed(function (): array {
    $order = $this->order;

    if (! $order) {
        return [];
    }

    $service = app(CurrencyService::class);
    $rows = [];

    foreach (Currency::cases() as $currency) {
        try {
            $value = $currency->format(
                $service->convert($order->balance(), $order->currency, $currency),
                app()->getLocale(),
            );
        } catch (\RuntimeException $exception) {
            $value = '—';
        }

        $rows[] = [
            'code' => $currency->value,
            'label' => $currency->label(),
            'symbol' => $currency->symbol(),
            'value' => $value,
            'is_base' => $currency === $order->currency,
        ];
    }

    return $rows;
});

$selectedMethod = computed(fn () => $this->methodId
    ? PaymentMethod::query()->find($this->methodId)
    : null);

$refreshOrder = function (): void {
    unset($this->order);
};

$selectMethod = function (int $id): void {
    $method = PaymentMethod::query()->findOrFail($id);

    $this->methodId = $method->id;
    $this->amount = $this->order ? Quantity::format($this->order->balance()) : '';
    $this->currency = $this->order?->currency->value ?? 'PYG';
    $this->cashAmounts = ['PYG' => '', 'USD' => '', 'BRL' => ''];
    $this->reference = '';
    $this->receivedAmount = '';
    $this->status = '';
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
};

$addCashPayment = function (PaymentService $service, CashSessionService $cash): void {
    if (! $this->order) {
        return;
    }

    $this->validate([
        'cashAmounts.PYG' => ['nullable', 'numeric', 'min:0'],
        'cashAmounts.USD' => ['nullable', 'numeric', 'min:0'],
        'cashAmounts.BRL' => ['nullable', 'numeric', 'min:0'],
        'guestNumber' => ['nullable', 'integer', 'min:1'],
    ]);

    try {
        $result = $service->confirmCashBundle(
            $this->order,
            $this->cashAmounts,
            auth()->user(),
            $cash->requireOpen(),
            $this->idempotencyKey,
        );

        $this->refreshOrder();
        $this->statusType = 'success';
        $this->status = __('cash.checkout.payment_added');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }

        $this->cashAmounts = ['PYG' => '', 'USD' => '', 'BRL' => ''];
        $this->idempotencyKey = (string) Str::uuid();
    } catch (\RuntimeException $exception) {
        $this->statusType = 'danger';
        $this->status = $exception->getMessage();
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    }
};

$addPayment = function (PaymentService $service, CashSessionService $cash): void {
    if (! $this->order) {
        return;
    }

    $hasCashAmounts = collect($this->cashAmounts)->contains(fn ($value) => $value !== '' && $value !== null);

    if ($this->selectedMethod?->type === PaymentMethodType::Cash && $hasCashAmounts) {
        $this->addCashPayment($service, $cash);

        return;
    }

    $this->validate([
        'methodId' => ['required', 'exists:payment_methods,id'],
        'amount' => ['required', 'numeric', 'min:0.01'],
        'currency' => ['required', 'in:'.implode(',', array_column(Currency::cases(), 'value'))],
        'reference' => ['nullable', 'string', 'max:120'],
        'receivedAmount' => ['nullable', 'numeric', 'min:0'],
        'guestNumber' => ['nullable', 'integer', 'min:1'],
    ]);

    try {
        $result = $service->confirm([
            'order_id' => $this->order->id,
            'payment_method_id' => $this->methodId,
            'amount' => $this->amount,
            'currency' => $this->currency,
            'reference' => $this->reference,
            'received_amount' => $this->receivedAmount,
            'guest_number' => $this->guestNumber ?: null,
            'idempotency_key' => $this->idempotencyKey,
        ], auth()->user(), $cash->requireOpen());

        $this->statusType = $result['duplicate'] ? 'warning' : 'success';
        $this->status = $result['duplicate']
            ? __('cash.checkout.duplicate_payment')
            : __('cash.checkout.payment_added');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }

        $this->refreshOrder();
        $this->lastPaymentId = $result['payment']->id;
        $this->amount = '';
        $this->reference = '';
        $this->receivedAmount = '';
        $this->idempotencyKey = (string) Str::uuid();
    } catch (\RuntimeException $exception) {
        $this->statusType = 'danger';
        $this->status = $exception->getMessage();
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    }
};

$printPrecheck = function (PrecheckService $service) {
    if (! $this->order) {
        return;
    }

    $precheck = $service->generate($this->order, auth()->user());

    return Redirect::route('cash.precheck.print', ['precheck' => $precheck->id]);
};

$reprintPrecheck = function (PrecheckService $service) {
    if (! $this->order) {
        return;
    }

    $precheck = $this->order->prechecks->last();

    if (! $precheck) {
        $precheck = $service->generate($this->order, auth()->user());
    }

    $service->reprint($precheck, auth()->user());

    return Redirect::route('cash.precheck.print', ['precheck' => $precheck->id, 'copy' => 1]);
};

$openSplit = function (SplitService $service): void {
    $this->showSplit = true;
    $this->splitMode = $this->order?->split_mode?->value ?? 'none';
    $this->calculateSplit($service);
};

$closeSplit = function (): void {
    $this->showSplit = false;
};

$changeMode = function (string $mode, SplitService $service): void {
    if (! in_array($mode, array_column(SplitMode::cases(), 'value'), true)) {
        return;
    }

    $this->splitMode = $mode;
    $this->calculateSplit($service);
};

$setAssignment = function (int $itemId, mixed $guest, SplitService $service): void {
    $this->assignments[$itemId] = $guest === '' || $guest === null ? null : (int) $guest;
    $this->calculateSplit($service);
};

$setManual = function (int $guest, string $value, SplitService $service): void {
    $this->manualAmounts[$guest] = $value;
    $this->calculateSplit($service);
};

$calculateSplit = function (SplitService $service): void {
    if (! $this->order) {
        return;
    }

    try {
        $this->splitRows = $service->calculate(
            $this->order,
            SplitMode::from($this->splitMode),
            $this->assignments,
            $this->manualAmounts,
        );
        $this->status = '';
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    } catch (\RuntimeException $exception) {
        $this->statusType = 'danger';
        $this->status = $exception->getMessage();
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    }
};

$applySplit = function (SplitService $service): void {
    if (! $this->order) {
        return;
    }

    try {
        $service->assign($this->order, $this->assignments);
        $this->splitRows = $service->calculate(
            $this->order,
            SplitMode::from($this->splitMode),
            $this->assignments,
            $this->manualAmounts,
        );
        $this->statusType = 'success';
        $this->status = __('cash.split.applied');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    } catch (\RuntimeException $exception) {
        $this->statusType = 'danger';
        $this->status = $exception->getMessage();
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    }
};

$startReturn = function (int $id): void {
    $this->returnItemId = $id;
    $this->returnReason = '';
    $this->status = '';
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
};

$closeReturn = function (): void {
    $this->returnItemId = null;
    $this->returnReason = '';
};

$openDiscount = function (): void {
    if (! $this->order) {
        return;
    }

    $this->showDiscount = true;
    $this->discountType = $this->order->discount_type?->value ?? 'percentage';
    $this->discountValue = $this->order->discount_value ? Quantity::format($this->order->discount_value) : '';
    $this->discountReason = $this->order->discount_reason ?? '';
};

$closeDiscount = function (): void {
    $this->showDiscount = false;
};

$applyDiscount = function (DiscountService $service): void {
    if (! $this->order) {
        return;
    }

    $this->validate([
        'discountType' => ['required', 'in:'.implode(',', array_column(ChargeType::cases(), 'value'))],
        'discountValue' => ['required', 'numeric', 'min:0.01'],
        'discountReason' => ['nullable', 'string', 'max:255'],
    ]);

    try {
        $service->apply(
            $this->order,
            ChargeType::from($this->discountType),
            $this->discountValue,
            $this->discountReason,
            auth()->user(),
        );

        $this->refreshOrder();
        $this->showDiscount = false;
        $this->statusType = 'success';
        $this->status = __('cash.discount.applied');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    } catch (\RuntimeException $exception) {
        $this->statusType = 'danger';
        $this->status = $exception->getMessage();
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    }
};

$removeDiscount = function (DiscountService $service): void {
    if (! $this->order) {
        return;
    }

    try {
        $service->remove($this->order, auth()->user());
        $this->refreshOrder();
        $this->showDiscount = false;
        $this->statusType = 'success';
        $this->status = __('cash.discount.removed');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    } catch (\RuntimeException $exception) {
        $this->statusType = 'danger';
        $this->status = $exception->getMessage();
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    }
};

$refundItem = function (RefundService $service): void {
    if (! $this->order) {
        return;
    }

    $item = $this->order->items->firstWhere('id', $this->returnItemId);

    if (! $item) {
        return;
    }

    try {
        $service->refundItem($item, $this->returnReason, auth()->user());
        $this->statusType = 'success';
        $this->status = __('refunds.returned');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
        $this->returnItemId = null;
        $this->returnReason = '';
    } catch (\RuntimeException $exception) {
        $this->statusType = 'danger';
        $this->status = $exception->getMessage();
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    }
};

?>

<div>
@if (! $this->order)
    <div class="lr-empty">
        <span class="lr-empty__icon"><i class="bi bi-receipt"></i></span>
        <h3>{{ __('cash.checkout.no_items') }}</h3>
        <a href="{{ route('cash.orders') }}" class="btn btn-primary mt-3">{{ __('cash.orders.title') }}</a>
    </div>
@else
    @php
        $activeOrder = $this->order;
        $currency = $activeOrder->currency;
    @endphp

    <div class="lr-page-header">
        <div>
            <span class="lr-eyebrow">{{ __('navigation.cash') }}</span>
            <h2>
                {{ __('cash.checkout.title') }} · {{ $activeOrder->session?->table?->name ?? '—' }}
                <span class="lr-badge lr-badge--waiter">{{ $activeOrder->session?->guest_count ?? 0 }} {{ __('pos.guests') }}</span>
            </h2>
            <p>{{ __('cash.orders.subtitle') }}</p>
        </div>
        <div class="lr-inline">
            <button type="button" class="btn btn-soft btn-lg" wire:click="printPrecheck">
                <i class="bi bi-printer"></i> {{ __('cash.checkout.print_precheck') }}
            </button>
            @if ($activeOrder->prechecks->isNotEmpty())
                <button type="button" class="btn btn-soft btn-lg" wire:click="reprintPrecheck">
                    <i class="bi bi-arrow-repeat"></i> {{ __('cash.checkout.reprint_precheck') }}
                </button>
            @endif
            <a href="{{ route('cash.orders') }}" class="btn btn-soft btn-lg">{{ __('common.back') }}</a>
        </div>
    </div>


    <section class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="lr-stat">
                <span class="lr-stat__icon"><i class="bi bi-receipt"></i></span>
                <div>
                    <p class="lr-stat__label">{{ __('cash.checkout.total') }}</p>
                    <p class="lr-stat__value">{{ $activeOrder->formattedTotal(app()->getLocale()) }}</p>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="lr-stat">
                <span class="lr-stat__icon is-secondary"><i class="bi bi-check2-circle"></i></span>
                <div>
                    <p class="lr-stat__label">{{ __('cash.checkout.paid') }}</p>
                    <p class="lr-stat__value">{{ $activeOrder->formattedPaid(app()->getLocale()) }}</p>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="lr-stat">
                <span class="lr-stat__icon is-accent"><i class="bi bi-cash-coin"></i></span>
                <div>
                    <p class="lr-stat__label">{{ __('cash.checkout.balance') }}</p>
                    <p class="lr-stat__value">{{ $activeOrder->formattedBalance(app()->getLocale()) }}</p>
                </div>
            </div>
        </div>
    </section>

    @if ($activeOrder->hasServiceCharge() || $activeOrder->hasDiscount())
        <div class="lr-ticket-line mb-4">
            <div class="d-flex justify-content-between">
                <span>{{ __('cash.checkout.subtotal') }}</span>
                <span>{{ $activeOrder->formattedSubtotal(app()->getLocale()) }}</span>
            </div>
            @if ($activeOrder->hasServiceCharge())
                <div class="d-flex justify-content-between">
                    <span>{{ $activeOrder->service_charge_label ?: __('cash.checkout.service_charge') }}</span>
                    <span>{{ $activeOrder->formattedServiceCharge(app()->getLocale()) }}</span>
                </div>
            @endif
            @if ($activeOrder->hasDiscount())
                <div class="d-flex justify-content-between text-danger">
                    <span>
                        {{ __('cash.checkout.discount') }}
                        @if ($activeOrder->discount_reason)
                            ({{ $activeOrder->discount_reason }})
                        @endif
                    </span>
                    <span>− {{ $activeOrder->formattedDiscount(app()->getLocale()) }}</span>
                </div>
            @endif
        </div>
    @endif

    @can('charge')
        <div class="lr-inline mb-4">
            @if ($activeOrder->hasDiscount())
                <button type="button" class="btn btn-soft btn-lg" wire:click="openDiscount">
                    <i class="bi bi-tag"></i> {{ __('cash.discount.title') }}: {{ $activeOrder->formattedDiscount(app()->getLocale()) }}
                </button>
            @else
                <button type="button" class="btn btn-soft btn-lg" wire:click="openDiscount">
                    <i class="bi bi-tag"></i> {{ __('cash.discount.add') }}
                </button>
            @endif
        </div>

        @if ($showDiscount)
            <section class="lr-card mb-4">
                <div class="lr-card__header">
                    <div>
                        <h3>{{ __('cash.discount.title') }}</h3>
                    </div>
                    <button type="button" class="btn btn-soft btn-sm" wire:click="closeDiscount">{{ __('common.close') }}</button>
                </div>
                <div class="lr-card__body">
                    @if (BigDecimal::of($activeOrder->paid())->compareTo(BigDecimal::zero()) > 0)
                        <p class="lr-text-small lr-text-muted mb-0">{{ __('cash.discount.locked_hint') }}</p>
                    @else
                        <div class="lr-form-grid">
                            <div>
                                <label class="form-label" for="discount-type">{{ __('cash.discount.type') }}</label>
                                <select id="discount-type" wire:model="discountType" class="form-select @error('discountType') is-invalid @enderror">
                                    @foreach (ChargeType::cases() as $type)
                                        <option value="{{ $type->value }}">{{ $type->label() }}</option>
                                    @endforeach
                                </select>
                                @error('discountType') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div>
                                <label class="form-label" for="discount-value">{{ __('cash.discount.value') }}</label>
                                <input id="discount-value" type="text" inputmode="decimal" wire:model="discountValue"
                                    class="form-control @error('discountValue') is-invalid @enderror">
                                @error('discountValue') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="is-full">
                                <label class="form-label" for="discount-reason">
                                    {{ __('cash.discount.reason') }}
                                    <span class="lr-text-small lr-text-muted">· {{ __('common.optional') }}</span>
                                </label>
                                <input id="discount-reason" type="text" wire:model="discountReason"
                                    class="form-control @error('discountReason') is-invalid @enderror"
                                    placeholder="{{ __('cash.discount.reason_placeholder') }}" maxlength="255">
                                @error('discountReason') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="d-flex justify-content-end gap-2 mt-3">
                            @if ($activeOrder->hasDiscount())
                                <button type="button" class="btn btn-outline-danger" wire:click="removeDiscount">
                                    {{ __('cash.discount.remove') }}
                                </button>
                            @endif
                            <button type="button" class="btn btn-primary" wire:click="applyDiscount">
                                {{ __('cash.discount.add') }}
                            </button>
                        </div>
                    @endif
                </div>
            </section>
        @endif
    @endcan

    <div class="lr-cash-equivalents">
        <p class="lr-cash-equivalents__title">
            <i class="bi bi-currency-exchange"></i> {{ __('cash.checkout.cash_equivalent') }}
        </p>
        <div class="lr-cash-equivalents__grid">
            @foreach ($this->equivalents as $equivalent)
                <div class="lr-cash-equivalent {{ $equivalent['is_base'] ? 'is-base' : '' }}">
                    <span class="lr-cash-equivalent__code">{{ $equivalent['code'] }}</span>
                    <div>
                        <small>{{ $equivalent['label'] }} ({{ $equivalent['symbol'] }})</small>
                        <strong>{{ $equivalent['value'] }}</strong>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    @if (BigDecimal::of($activeOrder->balance())->compareTo(BigDecimal::zero()) === 0)
        <div class="lr-alert mb-4" role="status">
            <i class="bi bi-check-circle-fill mt-1"></i>
            <span>{{ __('cash.checkout.balance_zero') }}</span>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-12 col-xl-7">
            <section class="lr-card mb-4">
                <div class="lr-card__header">
                    <div>
                        <h3>{{ __('cash.checkout.payment_methods') }}</h3>
                        <p>{{ __('cash.dashboard.no_session') }} — {{ __('cash.errors.no_open_session') }}</p>
                    </div>
                    <button type="button" class="btn btn-soft" wire:click="openSplit">
                        <i class="bi bi-diagram-3"></i> {{ __('cash.split.title') }}
                    </button>
                </div>
                <div class="lr-card__body">
                    <div class="lr-pos-product-grid">
                        @foreach ($this->methods as $method)
                            <button type="button"
                                class="lr-pos-product-card {{ (string) $methodId === (string) $method->id ? 'border-primary' : '' }}"
                                wire:click="selectMethod({{ $method->id }})"
                                wire:key="pay-method-{{ $method->id }}">
                                <span class="lr-pos-product-card__image">
                                    <i class="bi {{ $method->icon ?: $method->type->icon() }} fs-2"></i>
                                </span>
                                <span class="lr-pos-product-card__name">{{ $method->translate('name', app()->getLocale()) }}</span>
                                <span class="lr-text-small lr-text-muted">{{ $method->type->label() }}</span>
                            </button>
                        @endforeach
                    </div>

                    @if ($this->selectedMethod)
                        <hr class="my-4">
                        <form wire:submit="addPayment">
                            <div class="lr-form-grid">
                                @if ($this->selectedMethod->type === PaymentMethodType::Cash)
                                    <div class="lr-cash-due">
                                        <span>{{ __('cash.checkout.amount') }}</span>
                                        <strong>{{ $activeOrder->formattedBalance(app()->getLocale()) }}</strong>
                                    </div>
                                    <div class="lr-cash-grid">
                                        @foreach (Currency::cases() as $cashCurrency)
                                            <div>
                                                <label class="form-label" for="cash-{{ $cashCurrency->value }}">
                                                    {{ $cashCurrency->label() }} ({{ $cashCurrency->symbol() }})
                                                </label>
                                                <input id="cash-{{ $cashCurrency->value }}" type="text" inputmode="decimal"
                                                    wire:model="cashAmounts.{{ $cashCurrency->value }}" class="form-control"
                                                    @error('cashAmounts.'.$cashCurrency->value) is-invalid @enderror placeholder="0">
                                                @error('cashAmounts.'.$cashCurrency->value)
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        @endforeach
                                    </div>
                                    <p class="lr-text-small lr-text-muted mb-0">{{ __('cash.checkout.cash_hint') }}</p>
                                @else
                                    <div>
                                        <label class="form-label" for="pay-amount">{{ __('cash.checkout.amount') }}</label>
                                        <input id="pay-amount" type="text" inputmode="decimal" wire:model="amount"
                                            class="form-control @error('amount') is-invalid @enderror">
                                        @error('amount') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>
                                    <div>
                                        <label class="form-label" for="pay-currency">{{ __('cash.checkout.currency') }}</label>
                                        <select id="pay-currency" wire:model="currency" class="form-select">
                                            @foreach (Currency::options() as $value => $label)
                                                <option value="{{ $value }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endif
                                @if ($this->selectedMethod->requires_reference)
                                    <div>
                                        <label class="form-label" for="pay-reference">{{ __('cash.checkout.reference') }}</label>
                                        <input id="pay-reference" type="text" wire:model="reference" class="form-control" maxlength="120">
                                    </div>
                                @endif
                                @if ($activeOrder->split_mode !== SplitMode::None)
                                    <div>
                                        <label class="form-label" for="pay-guest">{{ __('cash.checkout.guest') }}</label>
                                        <select id="pay-guest" wire:model="guestNumber" class="form-select">
                                            <option value="">—</option>
                                            @for ($i = 1; $i <= ($activeOrder->session?->guest_count ?? 1); $i++)
                                                <option value="{{ $i }}">{{ __('cash.split.guest_label', ['number' => $i]) }}</option>
                                            @endfor
                                        </select>
                                    </div>
                                @endif
                            </div>
                            <div class="d-flex justify-content-end mt-3">
                                <button type="submit" class="btn btn-primary btn-lg" wire:loading.attr="disabled">
                                    <span wire:loading.remove><i class="bi bi-plus-lg"></i> {{ __('cash.checkout.add_payment') }}</span>
                                    <span wire:loading>{{ __('common.loading') }}</span>
                                </button>
                            </div>
                        </form>
                    @endif
                </div>
            </section>

            @if ($showSplit)
                <section class="lr-card mb-4">
                    <div class="lr-card__header">
                        <div>
                            <h3>{{ __('cash.split.title') }}</h3>
                            <p>{{ __('cash.split.manual_hint') }}</p>
                        </div>
                        <button type="button" class="btn btn-soft btn-sm" wire:click="closeSplit">{{ __('common.close') }}</button>
                    </div>
                    <div class="lr-card__body">
                        <div class="mb-3">
                            <label class="form-label" for="split-mode">{{ __('cash.split.mode') }}</label>
                            <select id="split-mode" class="form-select" wire:model="splitMode"
                                wire:change="changeMode($event.target.value)">
                                <option value="">—</option>
                                @foreach (SplitMode::options() as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        @if ($splitMode === 'occupant' || $splitMode === 'product')
                            <h4 class="h6">{{ __('cash.split.assign_items') }}</h4>
                            <div class="table-responsive lr-table-responsive mb-3">
                                <table class="table lr-table align-middle">
                                    <thead>
                                        <tr>
                                            <th>{{ __('catalog.fields.name') }}</th>
                                            <th>{{ __('cash.split.per_guest') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($activeOrder->items as $item)
                                            <tr>
                                                <td><x-menu-code :code="$item->menu_code" compact /> {{ Quantity::format($item->quantity) }} × {{ $item->product_name }}</td>
                                                <td>
                                                    <select class="form-select form-select-sm" wire:model="assignments.{{ $item->id }}"
                                                        wire:change="setAssignment({{ $item->id }}, $event.target.value)">
                                                        <option value="">{{ __('cash.split.shared') }}</option>
                                                        @for ($i = 1; $i <= ($activeOrder->session?->guest_count ?? 1); $i++)
                                                            <option value="{{ $i }}"
                                                                {{ (string) ($assignments[$item->id] ?? '') === (string) $i ? 'selected' : '' }}>
                                                                {{ __('cash.split.guest_label', ['number' => $i]) }}
                                                            </option>
                                                        @endfor
                                                    </select>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif

                        @if ($splitMode === 'manual')
                            <div class="lr-form-grid mb-3">
                                @for ($i = 1; $i <= ($activeOrder->session?->guest_count ?? 1); $i++)
                                    <div>
                                        <label class="form-label">{{ __('cash.split.guest_label', ['number' => $i]) }}</label>
                                        <input type="text" inputmode="decimal" class="form-control"
                                            wire:model="manualAmounts.{{ $i }}"
                                            wire:change="setManual({{ $i }}, $event.target.value)">
                                    </div>
                                @endfor
                            </div>
                        @endif

                        @if ($splitRows)
                            <div class="table-responsive lr-table-responsive mb-3">
                                <table class="table lr-table align-middle">
                                    <thead>
                                        <tr>
                                            <th>{{ __('cash.split.per_guest') }}</th>
                                            <th>{{ __('cash.split.total') }}</th>
                                            <th>{{ __('cash.split.paid') }}</th>
                                            <th>{{ __('cash.split.balance') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($splitRows as $row)
                                            <tr>
                                                <td class="fw-semibold">{{ $row['label'] }}</td>
                                                <td>{{ $currency->format($row['total'], app()->getLocale()) }}</td>
                                                <td>{{ $currency->format($row['paid'], app()->getLocale()) }}</td>
                                                <td>{{ $currency->format($row['balance'], app()->getLocale()) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif

                        <button type="button" class="btn btn-primary" wire:click="applySplit">
                            <i class="bi bi-check2"></i> {{ __('cash.split.apply') }}
                        </button>
                    </div>
                </section>
            @endif
        </div>

        <div class="col-12 col-xl-5">
            <section class="lr-card">
                <div class="lr-card__header">
                    <div>
                        <h3>{{ __('cash.checkout.payments_history') }}</h3>
                        <p>{{ $activeOrder->payments->count() }} {{ __('pos.items') }}</p>
                    </div>
                </div>
                <div class="lr-card__body">
                    @if ($activeOrder->payments->isEmpty())
                        <div class="lr-empty">
                            <span class="lr-empty__icon"><i class="bi bi-cash"></i></span>
                            <p>{{ __('cash.checkout.no_payments') }}</p>
                        </div>
                    @else
                        <div class="table-responsive lr-table-responsive">
                            <table class="table lr-table align-middle">
                                <thead>
                                    <tr>
                                        <th>{{ __('cash.checkout.method') }}</th>
                                        <th>{{ __('cash.checkout.amount') }}</th>
                                        <th>{{ __('cash.checkout.date') }}</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($activeOrder->payments->sortByDesc('confirmed_at') as $payment)
                                        <tr wire:key="payment-{{ $payment->id }}">
                                            <td>
                                                <div class="fw-semibold">{{ $payment->method->translate('name', app()->getLocale()) }}</div>
                                                <div class="lr-text-small lr-text-muted">{{ $payment->status->label() }}</div>
                                                @if ($payment->reference)
                                                    <div class="lr-text-small">{{ $payment->reference }}</div>
                                                @endif
                                            </td>
                                            <td class="fw-bold">{{ $payment->currency->format($payment->amount, app()->getLocale()) }}</td>
                                            <td class="lr-text-small">{{ $payment->confirmed_at?->translatedFormat('d/m H:i') }}</td>
                                            <td>
                                                <a class="btn btn-soft btn-sm"
                                                    href="{{ route('cash.payment.receipt', $payment) }}">
                                                    <i class="bi bi-printer"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </section>

            <section class="lr-card mt-4">
                <div class="lr-card__header">
                    <div>
                        <h3>{{ __('refunds.title') }}</h3>
                        <p>{{ __('refunds.subtitle') }}</p>
                    </div>
                </div>
                <div class="lr-card__body">
                    @php
                        $returnable = $activeOrder->items->filter(fn ($item) => $item->status === OrderItemStatus::Served);
                    @endphp

                    @if ($returnable->isEmpty())
                        <p class="lr-text-small lr-text-muted mb-0">{{ __('refunds.no_items') }}</p>
                    @else
                        <div class="table-responsive lr-table-responsive">
                            <table class="table lr-table align-middle">
                                <thead>
                                    <tr>
                                        <th>{{ __('refunds.fields.item') }}</th>
                                        <th>{{ __('refunds.fields.amount') }}</th>
                                        <th class="text-end">{{ __('common.actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($returnable as $item)
                                        <tr wire:key="return-{{ $item->id }}">
                                            <td><x-menu-code :code="$item->menu_code" compact /> {{ Quantity::format($item->quantity) }} × {{ $item->product_name }}</td>
                                            <td>{{ $activeOrder->currency->format($item->lineTotal(), app()->getLocale()) }}</td>
                                            <td>
                                                @can('refund')
                                                    <button type="button" class="btn btn-outline-danger btn-sm"
                                                        wire:click="startReturn({{ $item->id }})">
                                                        <i class="bi bi-arrow-repeat"></i> {{ __('refunds.return_action') }}
                                                    </button>
                                                @endcan
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif

                    @if ($returnItemId)
                        <div class="lr-ticket-line mt-3">
                            <strong>{{ __('refunds.return_action') }}</strong>
                            <input type="text" wire:model="returnReason" class="form-control mt-2"
                                placeholder="{{ __('refunds.fields.reason') }}">
                            <div class="lr-inline mt-2">
                                <button type="button" class="btn btn-danger btn-sm" wire:click="refundItem">
                                    {{ __('common.confirm') }}
                                </button>
                                <button type="button" class="btn btn-soft btn-sm" wire:click="closeReturn">
                                    {{ __('common.cancel') }}
                                </button>
                            </div>
                        </div>
                    @endif

                    @if ($activeOrder->refunds->isNotEmpty())
                        <h4 class="h6 mt-4">{{ __('refunds.refunds') }}</h4>
                        <div class="table-responsive lr-table-responsive">
                            <table class="table lr-table align-middle">
                                <thead>
                                    <tr>
                                        <th>{{ __('refunds.fields.item') }}</th>
                                        <th>{{ __('refunds.fields.reason') }}</th>
                                        <th>{{ __('refunds.fields.amount') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($activeOrder->refunds as $refund)
                                        <tr>
                                            <td>{{ $refund->item?->product_name ?? '—' }}</td>
                                            <td class="lr-text-small">{{ $refund->reason }}</td>
                                            <td class="fw-bold">{{ $refund->currency->format($refund->amount, app()->getLocale()) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </section>
        </div>
    </div>
@endif
</div>
