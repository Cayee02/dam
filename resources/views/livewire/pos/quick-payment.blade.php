<?php

use App\Enums\Currency;
use App\Enums\PaymentMethodType;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Services\CashSessionService;
use App\Services\PaymentService;
use App\Support\Money;
use App\Support\Quantity;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use function Livewire\Volt\{computed, state};

state([
    'orderId' => null,
    'methodId' => null,
    'amount' => '',
    'currency' => 'PYG',
    'cashAmounts' => ['PYG' => '', 'USD' => '', 'BRL' => ''],
    'reference' => '',
    'guestNumber' => '',
    'idempotencyKey' => fn () => (string) Str::uuid(),
    'status' => '',
    'statusType' => 'success',
]);

$order = computed(fn () => Order::query()
    ->with(['session.table', 'items.modifiers', 'payments.refunds'])
    ->find($this->orderId));

$methods = computed(fn () => PaymentMethod::query()->active()->with('translations')->orderBy('sort_order')->get());

$selectedMethod = computed(fn () => $this->methodId
    ? PaymentMethod::query()->find($this->methodId)
    : null);

$selectMethod = function (int $id): void {
    Gate::authorize('charge');

    $method = PaymentMethod::query()->findOrFail($id);

    $this->methodId = $method->id;
    $this->amount = $this->order ? Quantity::format($this->order->balance()) : '';
    $this->currency = $this->order?->currency->value ?? 'PYG';
    $this->cashAmounts = ['PYG' => '', 'USD' => '', 'BRL' => ''];
    $this->reference = '';
    $this->status = '';
};

$close = function (): void {
    $this->dispatch('quick-payment-closed');
};

$pay = function (PaymentService $service, CashSessionService $cash): void {
    Gate::authorize('charge');

    if (! $this->order) {
        return;
    }

    $hasCashAmounts = collect($this->cashAmounts)->contains(fn ($value) => $value !== '' && $value !== null);

    try {
        if ($this->selectedMethod?->type === PaymentMethodType::Cash && $hasCashAmounts) {
            $this->validate([
                'cashAmounts.PYG' => ['nullable', 'numeric', 'min:0'],
                'cashAmounts.USD' => ['nullable', 'numeric', 'min:0'],
                'cashAmounts.BRL' => ['nullable', 'numeric', 'min:0'],
            ]);

            $result = $service->confirmCashBundle(
                $this->order,
                $this->cashAmounts,
                auth()->user(),
                $cash->requireOpen(),
                $this->idempotencyKey,
            );
            $paymentId = $result['payments'][0]->id ?? null;
        } else {
            $this->validate([
                'methodId' => ['required', 'exists:payment_methods,id'],
                'amount' => ['required', 'numeric', 'min:0.01'],
                'currency' => ['required', 'in:'.implode(',', array_column(Currency::cases(), 'value'))],
                'reference' => ['nullable', 'string', 'max:120'],
                'guestNumber' => ['nullable', 'integer', 'min:1'],
            ]);

            $result = $service->confirm([
                'order_id' => $this->order->id,
                'payment_method_id' => $this->methodId,
                'amount' => $this->amount,
                'currency' => $this->currency,
                'reference' => $this->reference,
                'guest_number' => $this->guestNumber ?: null,
                'idempotency_key' => $this->idempotencyKey,
            ], auth()->user(), $cash->requireOpen());
            $paymentId = $result['payment']->id;
        }

        unset($this->order);
        $this->statusType = 'success';
        $this->status = __('pos.payment_registered');
        $this->dispatch('toast', message: $this->status, type: 'success');
        $this->dispatch('quick-payment-completed', orderId: $this->orderId, paymentId: $paymentId);

        $this->cashAmounts = ['PYG' => '', 'USD' => '', 'BRL' => ''];
        $this->reference = '';
        $this->idempotencyKey = (string) Str::uuid();
    } catch (\RuntimeException $exception) {
        $this->statusType = 'danger';
        $this->status = $exception->getMessage();
        $this->dispatch('toast', message: $this->status, type: 'danger');
    }
};

?>

<div class="lr-quick-pay">
    <div class="lr-quick-pay__header">
        <div>
            <span class="lr-eyebrow">{{ __('navigation.cash') }}</span>
            <h3><i class="bi bi-lightning-charge-fill"></i> {{ __('pos.quick_payment') }}</h3>
            <p>{{ __('pos.quick_payment_hint') }}</p>
        </div>
        <button type="button" class="lr-icon-btn" wire:click="close" aria-label="{{ __('common.close') }}">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    @if ($this->order)
        <div class="lr-quick-pay__balance">
            <span>{{ __('pos.table') }} {{ $this->order->session?->table?->name ?? '—' }}</span>
            <strong>{{ $this->order->formattedBalance(app()->getLocale()) }}</strong>
        </div>
    @endif

    <div class="lr-quick-pay__methods">
        @foreach ($this->methods as $method)
            <button type="button"
                class="lr-quick-pay__method {{ (string) $methodId === (string) $method->id ? 'is-active' : '' }}"
                wire:click="selectMethod({{ $method->id }})" wire:key="quick-method-{{ $method->id }}">
                <i class="bi {{ $method->icon ?: $method->type->icon() }}"></i>
                <span>{{ $method->translate('name', app()->getLocale()) }}</span>
            </button>
        @endforeach
    </div>

    @if ($this->selectedMethod)
        <div class="lr-quick-pay__form">
            @if ($this->selectedMethod->type === PaymentMethodType::Cash)
                <p class="lr-text-small lr-text-muted mb-0">
                    {{ __('cash.checkout.cash_hint') }}
                </p>
                <div class="lr-quick-pay__cash">
                    @foreach (Currency::cases() as $cashCurrency)
                        <div>
                            <label class="form-label" for="quick-cash-{{ $cashCurrency->value }}">
                                {{ $cashCurrency->label() }} ({{ $cashCurrency->symbol() }})
                            </label>
                            <input id="quick-cash-{{ $cashCurrency->value }}" type="text" inputmode="decimal"
                                wire:model="cashAmounts.{{ $cashCurrency->value }}" class="form-control" placeholder="0">
                        </div>
                    @endforeach
                </div>
            @else
                <div class="lr-quick-pay__row">
                    <div>
                        <label class="form-label" for="quick-amount">{{ __('cash.checkout.amount') }}</label>
                        <input id="quick-amount" type="text" inputmode="decimal" wire:model="amount" class="form-control">
                    </div>
                    <div>
                        <label class="form-label" for="quick-currency">{{ __('cash.checkout.currency') }}</label>
                        <select id="quick-currency" wire:model="currency" class="form-select">
                            @foreach (Currency::options() as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            @endif

            @if ($this->selectedMethod->requires_reference)
                <div>
                    <label class="form-label" for="quick-reference">{{ __('cash.checkout.reference') }}</label>
                    <input id="quick-reference" type="text" wire:model="reference" class="form-control" maxlength="120">
                </div>
            @endif

            @if ($status)
                <div class="lr-alert {{ $statusType === 'danger' ? 'lr-alert--danger' : '' }}" role="status">
                    <span>{{ $status }}</span>
                </div>
            @endif

            <button type="button" class="btn btn-primary btn-lg w-100" wire:click="pay" wire:loading.attr="disabled">
                <i class="bi bi-cash-coin"></i> {{ __('cash.checkout.add_payment') }}
            </button>
        </div>
    @endif
</div>
