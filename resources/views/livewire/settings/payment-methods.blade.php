<?php

use App\Enums\AuditEvent;
use App\Enums\PaymentMethodType;
use App\Models\PaymentMethod;
use App\Services\AuditLogger;
use App\Services\TranslationFormService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use function Livewire\Volt\{computed, layout, state, usesPagination};

layout('layouts.admin');

usesPagination();

state([
    'search' => '',
    'showForm' => false,
    'editingId' => null,
    'code' => '',
    'names' => ['es' => '', 'en' => '', 'ko' => ''],
    'type' => 'other',
    'icon' => '',
    'requires_reference' => false,
    'is_active' => true,
    'sort_order' => 0,
    'status' => '',
    'statusType' => 'success',
]);

$methods = computed(function () {
    return PaymentMethod::query()
        ->with('translations')
        ->when($this->search !== '', fn ($query) => $query->where('name', 'like', '%'.$this->search.'%'))
        ->orderBy('sort_order')
        ->orderBy('name')
        ->paginate(12);
});

$create = function (): void {
    $this->reset(['names', 'status']);
    $this->names = ['es' => '', 'en' => '', 'ko' => ''];
    $this->code = '';
    $this->type = PaymentMethodType::Other->value;
    $this->icon = '';
    $this->requires_reference = false;
    $this->is_active = true;
    $this->sort_order = 0;
    $this->editingId = null;
    $this->showForm = true;
};

$edit = function (int $id, TranslationFormService $form): void {
    $method = PaymentMethod::query()->with('translations')->findOrFail($id);

    $this->names = $form->values($method, 'name', 'name');
    $this->code = $method->code;
    $this->type = $method->type->value;
    $this->icon = $method->icon ?? '';
    $this->requires_reference = $method->requires_reference;
    $this->is_active = $method->is_active;
    $this->sort_order = $method->sort_order;
    $this->editingId = $method->id;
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

$save = function (TranslationFormService $form, AuditLogger $audit) {
    $typeValues = implode(',', array_column(PaymentMethodType::cases(), 'value'));

    $this->validate([
        'code' => [
            'required',
            'string',
            'max:40',
            'regex:/^[a-z0-9_-]+$/',
            Rule::unique('payment_methods', 'code')->ignore($this->editingId),
        ],
        'names.es' => ['required', 'string', 'max:100'],
        'names.en' => ['nullable', 'string', 'max:100'],
        'names.ko' => ['nullable', 'string', 'max:100'],
        'type' => ['required', 'in:'.$typeValues],
        'icon' => ['nullable', 'string', 'max:60'],
        'requires_reference' => ['boolean'],
        'is_active' => ['boolean'],
        'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
    ], [], [
        'code' => __('payment_methods.fields.code'),
        'names.es' => __('payment_methods.fields.name'),
        'type' => __('payment_methods.fields.type'),
    ]);

    $creating = $this->editingId === null;
    $method = $creating ? new PaymentMethod() : PaymentMethod::query()->findOrFail($this->editingId);
    $oldValues = $creating ? [] : [
        'code' => $method->code,
        'name' => $method->name,
        'type' => $method->type->value,
        'is_active' => $method->is_active,
    ];

    $nameTranslations = $form->apply($method, 'name', 'name', $this->names);
    $method->code = $this->code;
    $method->type = PaymentMethodType::from($this->type);
    $method->icon = $this->icon ?: PaymentMethodType::from($this->type)->icon();
    $method->requires_reference = (bool) $this->requires_reference;
    $method->is_active = (bool) $this->is_active;
    $method->sort_order = (int) $this->sort_order;

    DB::transaction(function () use ($method, $nameTranslations, $creating, $oldValues, $audit): void {
        $method->save();
        $method->syncTranslations(['name' => $nameTranslations]);

        $audit->log(
            AuditEvent::CatalogChanged,
            $method,
            $oldValues,
            [
                'code' => $method->code,
                'name' => $method->name,
                'type' => $method->type->value,
                'is_active' => $method->is_active,
            ],
            description: ($creating ? 'Payment method created: ' : 'Payment method updated: ').$method->name,
        );
    });

    $this->status = $creating ? __('payment_methods.created') : __('payment_methods.updated');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    $this->statusType = 'success';
    $this->showForm = false;
    $this->editingId = null;
};

$toggleStatus = function (int $id, AuditLogger $audit): void {
    $method = PaymentMethod::query()->findOrFail($id);
    $old = $method->is_active;
    $method->update(['is_active' => ! $old]);

    $audit->log(
        AuditEvent::CatalogChanged,
        $method,
        ['is_active' => $old],
        ['is_active' => $method->is_active],
        description: 'Payment method status updated: '.$method->name,
    );

    $this->statusType = 'success';
    $this->status = __('settings.saved');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
};

$delete = function (int $id, AuditLogger $audit): void {
    $method = PaymentMethod::query()->findOrFail($id);
    $name = $method->name;

    $method->purgeTranslations();
    $method->delete();

    $audit->log(AuditEvent::CatalogChanged, description: 'Payment method deleted: '.$name);

    $this->statusType = 'success';
    $this->status = __('settings.saved');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
};

?>

<div>
    <div class="lr-page-header">
        <div>
            <span class="lr-eyebrow">{{ __('navigation.settings') }}</span>
            <h2>{{ __('payment_methods.title') }}</h2>
            <p>{{ __('payment_methods.subtitle') }}</p>
        </div>
        <button type="button" class="btn btn-primary btn-lg" wire:click="create">
            <i class="bi bi-plus-lg"></i> {{ __('payment_methods.new') }}
        </button>
    </div>


    @if ($showForm)
        <section class="lr-card mb-4">
            <div class="lr-card__header">
                <h3>{{ $editingId ? __('payment_methods.edit') : __('payment_methods.new') }}</h3>
                <button type="button" class="btn btn-soft btn-sm" wire:click="cancelEdit">
                    <i class="bi bi-x-lg"></i> {{ __('common.cancel') }}
                </button>
            </div>
            <div class="lr-card__body">
                <form wire:submit="save">
                    <div class="lr-form-grid">
                        <div>
                            <label class="form-label" for="payment-code">{{ __('payment_methods.fields.code') }}</label>
                            <input id="payment-code" type="text" wire:model="code"
                                class="form-control @error('code') is-invalid @enderror" maxlength="40">
                            <div class="form-text">{{ __('payment_methods.code_help') }}</div>
                            @error('code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="form-label" for="payment-type">{{ __('payment_methods.fields.type') }}</label>
                            <select id="payment-type" wire:model="type" class="form-select @error('type') is-invalid @enderror">
                                @foreach (PaymentMethodType::options() as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        @foreach (config('restaurant.locales') as $code => $locale)
                            <x-translation-field property="names" :locale="$code"
                                :label="$code === 'es' ? __('payment_methods.fields.name') : __('payment_methods.fields.name_'.$code)"
                                :required="$code === 'es'" />
                        @endforeach
                        <div>
                            <label class="form-label" for="payment-icon">{{ __('payment_methods.fields.icon') }}</label>
                            <input id="payment-icon" type="text" wire:model="icon" class="form-control" maxlength="60"
                                placeholder="bi-cash-coin">
                        </div>
                        <div>
                            <label class="form-label">{{ __('common.status') }}</label>
                            <div class="form-check form-switch mt-2">
                                <input id="payment-active" class="form-check-input" type="checkbox" role="switch" wire:model="is_active">
                                <label class="form-check-label" for="payment-active">{{ __('payment_methods.fields.active') }}</label>
                            </div>
                            <div class="form-check form-switch">
                                <input id="payment-reference" class="form-check-input" type="checkbox" role="switch" wire:model="requires_reference">
                                <label class="form-check-label" for="payment-reference">{{ __('payment_methods.fields.requires_reference') }}</label>
                            </div>
                            <div class="form-text">{{ __('payment_methods.reference_help') }}</div>
                        </div>
                        <div>
                            <label class="form-label" for="payment-order">{{ __('payment_methods.fields.sort_order') }}</label>
                            <input id="payment-order" type="number" min="0" max="9999" wire:model="sort_order"
                                class="form-control @error('sort_order') is-invalid @enderror">
                            @error('sort_order') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    <p class="form-text mt-3">{{ __('catalog.translations.hint') }}</p>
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
                    <label class="form-label" for="payment-search">{{ __('common.search') }}</label>
                    <input id="payment-search" type="search" wire:model.live.debounce.300ms="search"
                        placeholder="{{ __('catalog.products.search_placeholder') }}" class="form-control">
                </div>
                <div class="col-12 col-md-4 d-flex align-items-end">
                    <button type="button" class="btn btn-soft w-100" wire:click="clearFilters">
                        <i class="bi bi-arrow-counterclockwise"></i> {{ __('common.reset') }}
                    </button>
                </div>
            </div>

            @if ($this->methods->isEmpty())
                <div class="lr-empty">
                    <span class="lr-empty__icon"><i class="bi bi-credit-card"></i></span>
                    <h3>{{ __('payment_methods.empty') }}</h3>
                    <p>{{ __('payment_methods.empty_hint') }}</p>
                </div>
            @else
                <div class="table-responsive lr-table-responsive">
                    <table class="table lr-table align-middle">
                        <thead>
                            <tr>
                                <th>{{ __('payment_methods.fields.name') }}</th>
                                <th>{{ __('payment_methods.fields.code') }}</th>
                                <th>{{ __('payment_methods.fields.type') }}</th>
                                <th>{{ __('payment_methods.fields.requires_reference') }}</th>
                                <th>{{ __('common.status') }}</th>
                                <th class="text-end">{{ __('common.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->methods as $method)
                                <tr wire:key="payment-method-{{ $method->id }}">
                                    <td>
                                        <div class="lr-table__primary">
                                            <span class="lr-stat__icon"><i class="bi {{ $method->icon ?: $method->type->icon() }}"></i></span>
                                            <span class="fw-semibold">{{ $method->translate('name') }}</span>
                                        </div>
                                    </td>
                                    <td><code>{{ $method->code }}</code></td>
                                    <td>{{ $method->type->label() }}</td>
                                    <td>{{ $method->requires_reference ? __('common.yes') : __('common.no') }}</td>
                                    <td>
                                        <button type="button"
                                            class="lr-badge {{ $method->is_active ? 'lr-badge--active' : 'lr-badge--inactive' }} border-0"
                                            wire:click="toggleStatus({{ $method->id }})">
                                            {{ $method->is_active ? __('common.active') : __('common.inactive') }}
                                        </button>
                                    </td>
                                    <td>
                                        <div class="d-flex justify-content-end gap-2">
                                            <button type="button" class="btn btn-soft btn-sm" wire:click="edit({{ $method->id }})">
                                                <i class="bi bi-pencil"></i> {{ __('common.edit') }}
                                            </button>
                                            <button type="button" class="btn btn-outline-danger btn-sm"
                                                wire:click="delete({{ $method->id }})"
                                                wire:confirm="{{ __('payment_methods.delete_confirm', ['name' => $method->translate('name')]) }}">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">{{ $this->methods->links() }}</div>
            @endif
        </div>
    </section>
</div>
