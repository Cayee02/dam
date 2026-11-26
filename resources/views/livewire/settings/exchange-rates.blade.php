<?php

use App\Enums\AuditEvent;
use App\Enums\Currency;
use App\Models\ExchangeRate;
use App\Models\RestaurantProfile;
use App\Services\AuditLogger;
use App\Services\CurrencyService;
use Illuminate\Support\Facades\DB;
use function Livewire\Volt\{computed, layout, state, usesPagination};

layout('layouts.admin');

usesPagination();

state([
    'search' => '',
    'showForm' => false,
    'editingId' => null,
    'from' => 'USD',
    'to' => 'PYG',
    'rate' => '',
    'effective_at' => '',
    'note' => '',
    'calc_amount' => '',
    'calc_from' => 'USD',
    'calc_to' => 'PYG',
    'calc_result' => '',
    'status' => '',
    'statusType' => 'success',
]);

$rates = computed(function () {
    return ExchangeRate::query()
        ->with('creator')
        ->when($this->search !== '', fn ($query) => $query->where('from_currency', 'like', '%'.strtoupper($this->search).'%')
            ->orWhere('to_currency', 'like', '%'.strtoupper($this->search).'%'))
        ->latest('effective_at')
        ->latest('id')
        ->paginate(12);
});

$create = function (): void {
    $this->reset(['status']);
    $base = RestaurantProfile::current()->base_currency;
    $this->from = Currency::USD === $base ? Currency::PYG->value : Currency::USD->value;
    $this->to = $base->value;
    $this->rate = '';
    $this->effective_at = now()->toDateString();
    $this->note = '';
    $this->editingId = null;
    $this->showForm = true;
};

$edit = function (int $id): void {
    $rate = ExchangeRate::query()->findOrFail($id);

    $this->from = $rate->from_currency->value;
    $this->to = $rate->to_currency->value;
    $this->rate = rtrim(rtrim($rate->rate, '0'), '.') ?: '0';
    $this->effective_at = $rate->effective_at->toDateString();
    $this->note = $rate->note ?? '';
    $this->editingId = $rate->id;
    $this->status = '';
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    $this->showForm = true;
};

$cancelEdit = function (): void {
    $this->showForm = false;
    $this->editingId = null;
    $this->status = '';
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
};

$clearFilters = function (): void {
    $this->reset(['search']);
};

$save = function (AuditLogger $audit) {
    $currencyValues = implode(',', array_column(Currency::cases(), 'value'));

    $this->validate([
        'from' => ['required', 'in:'.$currencyValues],
        'to' => ['required', 'in:'.$currencyValues, 'different:from'],
        'rate' => ['required', 'numeric', 'gt:0', 'regex:/^\d{1,12}(\.\d{1,8})?$/'],
        'effective_at' => ['required', 'date'],
        'note' => ['nullable', 'string', 'max:255'],
    ], [], [
        'from' => __('exchange_rates.fields.from'),
        'to' => __('exchange_rates.fields.to'),
        'rate' => __('exchange_rates.fields.rate'),
        'effective_at' => __('exchange_rates.fields.effective_at'),
    ]);

    $exists = ExchangeRate::query()
        ->where('from_currency', $this->from)
        ->where('to_currency', $this->to)
        ->whereDate('effective_at', $this->effective_at)
        ->when($this->editingId, fn ($query) => $query->whereKeyNot($this->editingId))
        ->exists();

    if ($exists) {
        $this->addError('effective_at', __('validation.unique', ['attribute' => __('exchange_rates.fields.effective_at')]));

        return;
    }

    $creating = $this->editingId === null;
    $rate = $creating ? new ExchangeRate() : ExchangeRate::query()->findOrFail($this->editingId);
    $oldValues = $creating ? [] : [
        'from' => $rate->from_currency->value,
        'to' => $rate->to_currency->value,
        'rate' => $rate->rate,
        'effective_at' => $rate->effective_at->toDateString(),
    ];

    $rate->from_currency = Currency::from($this->from);
    $rate->to_currency = Currency::from($this->to);
    $rate->rate = $this->rate;
    $rate->effective_at = $this->effective_at;
    $rate->note = $this->note ?: null;

    if ($creating) {
        $rate->created_by = auth()->id();
    }

    DB::transaction(function () use ($rate, $creating, $oldValues, $audit): void {
        $rate->save();

        $audit->log(
            AuditEvent::CatalogChanged,
            $rate,
            $oldValues,
            [
                'from' => $rate->from_currency->value,
                'to' => $rate->to_currency->value,
                'rate' => $rate->rate,
                'effective_at' => $rate->effective_at->toDateString(),
            ],
            description: ($creating ? 'Exchange rate created: ' : 'Exchange rate updated: ').$rate->from_currency->value.' → '.$rate->to_currency->value,
        );
    });

    $this->status = $creating ? __('exchange_rates.created') : __('exchange_rates.updated');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    $this->statusType = 'success';
    $this->showForm = false;
    $this->editingId = null;
};

$delete = function (int $id, AuditLogger $audit): void {
    $rate = ExchangeRate::query()->findOrFail($id);
    $description = $rate->from_currency->value.' → '.$rate->to_currency->value;

    $rate->delete();

    $audit->log(AuditEvent::CatalogChanged, description: 'Exchange rate deleted: '.$description);

    $this->statusType = 'success';
    $this->status = __('settings.saved');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
};

$calculate = function (CurrencyService $service): void {
    $this->validate([
        'calc_amount' => ['required', 'numeric', 'min:0'],
        'calc_from' => ['required', 'in:'.implode(',', array_column(Currency::cases(), 'value'))],
        'calc_to' => ['required', 'in:'.implode(',', array_column(Currency::cases(), 'value'))],
    ]);

    try {
        $converted = $service->convert($this->calc_amount, Currency::from($this->calc_from), Currency::from($this->calc_to));
        $this->calc_result = Currency::from($this->calc_to)->format($converted, app()->getLocale());
        $this->statusType = 'success';
        $this->status = '';
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    } catch (\RuntimeException $exception) {
        $this->calc_result = '';
        $this->statusType = 'danger';
        $this->status = $exception->getMessage();
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    }
};

?>

<div>
    <div class="lr-page-header">
        <div>
            <span class="lr-eyebrow">{{ __('navigation.settings') }}</span>
            <h2>{{ __('exchange_rates.title') }}</h2>
            <p>{{ __('exchange_rates.subtitle') }}</p>
        </div>
        <button type="button" class="btn btn-primary btn-lg" wire:click="create">
            <i class="bi bi-plus-lg"></i> {{ __('exchange_rates.new') }}
        </button>
    </div>


    <div class="alert lr-alert--info d-flex align-items-start gap-2 mb-4" role="note">
        <i class="bi bi-info-circle-fill mt-1"></i>
        <span>{{ __('exchange_rates.base_hint') }}
            <a href="{{ route('settings.edit') }}">{{ __('navigation.settings') }}</a>
        </span>
    </div>

    <section class="lr-card mb-4">
        <div class="lr-card__header">
            <h3>{{ __('exchange_rates.converter') }}</h3>
            <p>{{ __('exchange_rates.converter_hint') }}</p>
        </div>
        <div class="lr-card__body">
            <form wire:submit="calculate">
                <div class="lr-form-grid">
                    <div>
                        <label class="form-label" for="calc-amount">{{ __('exchange_rates.amount') }}</label>
                        <input id="calc-amount" type="text" inputmode="decimal" wire:model="calc_amount" class="form-control">
                    </div>
                    <div>
                        <label class="form-label" for="calc-from">{{ __('exchange_rates.from') }}</label>
                        <select id="calc-from" wire:model="calc_from" class="form-select">
                            @foreach (Currency::options() as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label" for="calc-to">{{ __('exchange_rates.to') }}</label>
                        <select id="calc-to" wire:model="calc_to" class="form-select">
                            @foreach (Currency::options() as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="d-flex align-items-end">
                        <button type="submit" class="btn btn-dark w-100">
                            <i class="bi bi-arrow-repeat"></i> {{ __('exchange_rates.calculate') }}
                        </button>
                    </div>
                </div>
                @if ($calc_result)
                    <div class="lr-alert mt-3" role="status">
                        <i class="bi bi-check2-circle mt-1"></i>
                        <span class="fw-bold">{{ $calc_result }}</span>
                    </div>
                @endif
            </form>
        </div>
    </section>

    @if ($showForm)
        <section class="lr-card mb-4">
            <div class="lr-card__header">
                <h3>{{ $editingId ? __('exchange_rates.edit') : __('exchange_rates.new') }}</h3>
                <button type="button" class="btn btn-soft btn-sm" wire:click="cancelEdit">
                    <i class="bi bi-x-lg"></i> {{ __('common.cancel') }}
                </button>
            </div>
            <div class="lr-card__body">
                <form wire:submit="save">
                    <div class="lr-form-grid">
                        <div>
                            <label class="form-label" for="rate-from">{{ __('exchange_rates.fields.from') }}</label>
                            <select id="rate-from" wire:model="from" class="form-select @error('from') is-invalid @enderror">
                                @foreach (Currency::options() as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('from') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="form-label" for="rate-to">{{ __('exchange_rates.fields.to') }}</label>
                            <select id="rate-to" wire:model="to" class="form-select @error('to') is-invalid @enderror">
                                @foreach (Currency::options() as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('to') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="form-label" for="rate-value">{{ __('exchange_rates.fields.rate') }}</label>
                            <input id="rate-value" type="text" inputmode="decimal" wire:model="rate"
                                class="form-control @error('rate') is-invalid @enderror">
                            <div class="form-text">{{ __('exchange_rates.rate_help') }}</div>
                            @error('rate') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="form-label" for="rate-date">{{ __('exchange_rates.fields.effective_at') }}</label>
                            <input id="rate-date" type="date" wire:model="effective_at"
                                class="form-control @error('effective_at') is-invalid @enderror">
                            <div class="form-text">{{ __('exchange_rates.effective_help') }}</div>
                            @error('effective_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="is-full">
                            <label class="form-label" for="rate-note">{{ __('exchange_rates.fields.note') }}</label>
                            <input id="rate-note" type="text" wire:model="note" class="form-control" maxlength="255">
                        </div>
                    </div>
                    <div class="d-flex justify-content-end gap-2 mt-3">
                        <button type="button" class="btn btn-soft" wire:click="cancelEdit">{{ __('common.cancel') }}</button>
                        <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">
                            <span wire:loading.remove>{{ __('common.save') }}</span>
                            <span wire:loading>{{ __('common.loading') }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </section>
    @endif

    <section class="lr-card">
        <div class="lr-card__body">
            <div class="row g-2 mb-4">
                <div class="col-12 col-md-8">
                    <label class="form-label" for="rate-search">{{ __('common.search') }}</label>
                    <input id="rate-search" type="search" wire:model.live.debounce.300ms="search"
                        placeholder="USD, PYG, BRL…" class="form-control">
                </div>
                <div class="col-12 col-md-4 d-flex align-items-end">
                    <button type="button" class="btn btn-soft w-100" wire:click="clearFilters">
                        <i class="bi bi-arrow-counterclockwise"></i> {{ __('common.reset') }}
                    </button>
                </div>
            </div>

            @if ($this->rates->isEmpty())
                <div class="lr-empty">
                    <span class="lr-empty__icon"><i class="bi bi-arrow-left-right"></i></span>
                    <h3>{{ __('exchange_rates.empty') }}</h3>
                    <p>{{ __('exchange_rates.empty_hint') }}</p>
                </div>
            @else
                <div class="table-responsive lr-table-responsive">
                    <table class="table lr-table align-middle">
                        <thead>
                            <tr>
                                <th>{{ __('exchange_rates.from') }}</th>
                                <th>{{ __('exchange_rates.to') }}</th>
                                <th>{{ __('exchange_rates.fields.rate') }}</th>
                                <th>{{ __('exchange_rates.fields.effective_at') }}</th>
                                <th>{{ __('exchange_rates.fields.note') }}</th>
                                <th class="text-end">{{ __('common.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->rates as $item)
                                <tr wire:key="rate-{{ $item->id }}">
                                    <td><span class="lr-badge lr-badge--cashier">{{ $item->from_currency->value }}</span></td>
                                    <td><span class="lr-badge lr-badge--manager">{{ $item->to_currency->value }}</span></td>
                                    <td class="fw-semibold">{{ $item->rate }}</td>
                                    <td>{{ $item->effective_at->translatedFormat('d M Y') }}</td>
                                    <td class="lr-text-small lr-text-muted">{{ $item->note ?: '—' }}</td>
                                    <td>
                                        <div class="d-flex justify-content-end gap-2">
                                            <button type="button" class="btn btn-soft btn-sm" wire:click="edit({{ $item->id }})">
                                                <i class="bi bi-pencil"></i> {{ __('common.edit') }}
                                            </button>
                                            <button type="button" class="btn btn-outline-danger btn-sm"
                                                wire:click="delete({{ $item->id }})"
                                                wire:confirm="{{ __('exchange_rates.delete_confirm', ['from' => $item->from_currency->value, 'to' => $item->to_currency->value, 'date' => $item->effective_at->translatedFormat('d M Y')]) }}">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">{{ $this->rates->links() }}</div>
            @endif
        </div>
    </section>
</div>
