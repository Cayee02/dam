<?php

use App\Enums\AuditEvent;
use App\Models\Modifier;
use App\Models\ModifierGroup;
use App\Services\AuditLogger;
use App\Services\TranslationFormService;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use function Livewire\Volt\{computed, layout, state, usesPagination};

layout('layouts.admin');

usesPagination();

state([
    'search' => '',
    'groupFilter' => '',
    'showForm' => false,
    'editingId' => null,
    'modifier_group_id' => '',
    'names' => ['es' => '', 'en' => '', 'ko' => ''],
    'price_adjustment' => '0',
    'is_available' => true,
    'sort_order' => 0,
    'status' => '',
    'statusType' => 'success',
]);

$modifiers = computed(function () {
    return Modifier::query()
        ->with(['group.translations', 'translations'])
        ->when($this->search !== '', fn ($query) => $query->where('name', 'like', '%'.$this->search.'%'))
        ->when($this->groupFilter !== '', fn ($query) => $query->where('modifier_group_id', $this->groupFilter))
        ->orderBy('sort_order')
        ->orderBy('name')
        ->paginate(12);
});

$groups = computed(fn () => ModifierGroup::query()->with('translations')->orderBy('sort_order')->orderBy('name')->get(['id', 'name']));

$create = function (): void {
    $this->reset(['names', 'status']);
    $this->names = ['es' => '', 'en' => '', 'ko' => ''];
    $this->modifier_group_id = (string) ($this->groups->first()?->id ?? '');
    $this->price_adjustment = '0';
    $this->is_available = true;
    $this->sort_order = 0;
    $this->editingId = null;
    $this->showForm = true;
};

$edit = function (int $id, TranslationFormService $form): void {
    $modifier = Modifier::query()->with('translations')->findOrFail($id);

    $this->names = $form->values($modifier, 'name', 'name');
    $this->modifier_group_id = (string) $modifier->modifier_group_id;
    $this->price_adjustment = rtrim(rtrim($modifier->price_adjustment, '0'), '.') ?: '0';
    $this->is_available = $modifier->is_available;
    $this->sort_order = $modifier->sort_order;
    $this->editingId = $modifier->id;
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
    $this->reset(['search', 'groupFilter']);
};

$save = function (TranslationFormService $form, AuditLogger $audit) {
    $this->validate([
        'modifier_group_id' => ['required', 'exists:modifier_groups,id'],
        'names.es' => ['required', 'string', 'max:100'],
        'names.en' => ['nullable', 'string', 'max:100'],
        'names.ko' => ['nullable', 'string', 'max:100'],
        'price_adjustment' => ['required', 'numeric', 'min:0', 'regex:/^\d{1,14}(\.\d{1,4})?$/'],
        'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
        'is_available' => ['boolean'],
    ], [], [
        'modifier_group_id' => __('catalog.fields.group'),
        'names.es' => __('catalog.fields.name'),
        'price_adjustment' => __('catalog.fields.adjustment'),
    ]);

    $creating = $this->editingId === null;
    $modifier = $creating ? new Modifier() : Modifier::query()->findOrFail($this->editingId);
    $oldValues = $creating ? [] : [
        'name' => $modifier->name,
        'price_adjustment' => $modifier->price_adjustment,
        'is_available' => $modifier->is_available,
    ];

    $nameTranslations = $form->apply($modifier, 'name', 'name', $this->names);
    $modifier->modifier_group_id = (int) $this->modifier_group_id;
    $modifier->price_adjustment = BigDecimal::of($this->price_adjustment)->toScale(4, RoundingMode::HalfUp)->__toString();
    $modifier->is_available = (bool) $this->is_available;
    $modifier->sort_order = (int) $this->sort_order;

    DB::transaction(function () use ($modifier, $nameTranslations, $creating, $oldValues, $audit): void {
        $modifier->save();
        $modifier->syncTranslations(['name' => $nameTranslations]);

        $audit->log(
            AuditEvent::CatalogChanged,
            $modifier,
            $oldValues,
            [
                'name' => $modifier->name,
                'price_adjustment' => $modifier->price_adjustment,
                'is_available' => $modifier->is_available,
            ],
            description: ($creating ? 'Modifier created: ' : 'Modifier updated: ').$modifier->name,
        );
    });

    $this->status = $creating ? __('catalog.modifiers.created') : __('catalog.modifiers.updated');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    $this->statusType = 'success';
    $this->showForm = false;
    $this->editingId = null;
};

$toggleStatus = function (int $id, AuditLogger $audit): void {
    $modifier = Modifier::query()->findOrFail($id);
    $old = $modifier->is_available;
    $modifier->update(['is_available' => ! $old]);

    $audit->log(
        AuditEvent::CatalogChanged,
        $modifier,
        ['is_available' => $old],
        ['is_available' => $modifier->is_available],
        description: 'Modifier availability updated: '.$modifier->name,
    );

    $this->statusType = 'success';
    $this->status = __('settings.saved');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
};

$delete = function (int $id, AuditLogger $audit): void {
    $modifier = Modifier::query()->findOrFail($id);
    $name = $modifier->name;

    $modifier->purgeTranslations();
    $modifier->delete();

    $audit->log(AuditEvent::CatalogChanged, description: 'Modifier deleted: '.$name);

    $this->statusType = 'success';
    $this->status = __('settings.saved');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
};

?>

<div>
    <div class="lr-page-header">
        <div>
            <span class="lr-eyebrow">{{ __('navigation.catalog') }}</span>
            <h2>{{ __('catalog.modifiers.title') }}</h2>
            <p>{{ __('catalog.modifiers.subtitle') }}</p>
        </div>
        <button type="button" class="btn btn-primary btn-lg" wire:click="create">
            <i class="bi bi-plus-lg"></i> {{ __('catalog.modifiers.new') }}
        </button>
    </div>


    @if ($showForm)
        <section class="lr-card mb-4">
            <div class="lr-card__header">
                <h3>{{ $editingId ? __('catalog.modifiers.edit') : __('catalog.modifiers.new') }}</h3>
                <button type="button" class="btn btn-soft btn-sm" wire:click="cancelEdit">
                    <i class="bi bi-x-lg"></i> {{ __('common.cancel') }}
                </button>
            </div>
            <div class="lr-card__body">
                <form wire:submit="save">
                    <div class="lr-form-grid">
                        <div>
                            <label class="form-label" for="modifier-group">{{ __('catalog.fields.group') }}</label>
                            <select id="modifier-group" wire:model="modifier_group_id" class="form-select @error('modifier_group_id') is-invalid @enderror">
                                <option value="">{{ __('catalog.products.all_categories') }}</option>
                                @foreach ($this->groups as $group)
                                    <option value="{{ $group->id }}">{{ $group->translate('name') }}</option>
                                @endforeach
                            </select>
                            @error('modifier_group_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="form-label" for="modifier-adjustment">{{ __('catalog.fields.adjustment') }}</label>
                            <input id="modifier-adjustment" type="text" inputmode="decimal" wire:model="price_adjustment"
                                class="form-control @error('price_adjustment') is-invalid @enderror">
                            <div class="form-text">{{ __('catalog.modifiers.adjustment_help') }}</div>
                            @error('price_adjustment') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        @foreach (config('restaurant.locales') as $code => $locale)
                            <x-translation-field property="names" :locale="$code"
                                :label="$code === 'es' ? __('catalog.fields.name') : __('catalog.fields.name_'.$code)"
                                :required="$code === 'es'" />
                        @endforeach
                        <div>
                            <label class="form-label" for="modifier-order">{{ __('catalog.fields.sort_order') }}</label>
                            <input id="modifier-order" type="number" min="0" max="9999" wire:model="sort_order"
                                class="form-control @error('sort_order') is-invalid @enderror">
                            @error('sort_order') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="form-label">{{ __('common.status') }}</label>
                            <div class="form-check form-switch mt-2">
                                <input id="modifier-available" class="form-check-input" type="checkbox" role="switch" wire:model="is_available">
                                <label class="form-check-label" for="modifier-available">{{ __('catalog.fields.available') }}</label>
                            </div>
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
                <div class="col-12 col-md-5">
                    <label class="form-label" for="modifier-search">{{ __('common.search') }}</label>
                    <input id="modifier-search" type="search" wire:model.live.debounce.300ms="search"
                        placeholder="{{ __('catalog.products.search_placeholder') }}" class="form-control">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label" for="modifier-filter-group">{{ __('catalog.fields.group') }}</label>
                    <select id="modifier-filter-group" wire:model.live="groupFilter" class="form-select">
                        <option value="">{{ __('catalog.products.all_categories') }}</option>
                        @foreach ($this->groups as $group)
                            <option value="{{ $group->id }}">{{ $group->translate('name') }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-3 d-flex align-items-end">
                    <button type="button" class="btn btn-soft w-100" wire:click="clearFilters">
                        <i class="bi bi-arrow-counterclockwise"></i> {{ __('common.reset') }}
                    </button>
                </div>
            </div>

            @if ($this->modifiers->isEmpty())
                <div class="lr-empty">
                    <span class="lr-empty__icon"><i class="bi bi-plus-square"></i></span>
                    <h3>{{ __('catalog.modifiers.empty') }}</h3>
                    <p>{{ __('catalog.modifiers.empty_hint') }}</p>
                </div>
            @else
                <div class="table-responsive lr-table-responsive">
                    <table class="table lr-table align-middle">
                        <thead>
                            <tr>
                                <th>{{ __('catalog.fields.name') }}</th>
                                <th>{{ __('catalog.fields.group') }}</th>
                                <th>{{ __('catalog.fields.adjustment') }}</th>
                                <th>{{ __('common.status') }}</th>
                                <th class="text-end">{{ __('common.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->modifiers as $modifier)
                                <tr wire:key="modifier-{{ $modifier->id }}">
                                    <td class="fw-semibold">{{ $modifier->translate('name') }}</td>
                                    <td class="lr-text-small">{{ $modifier->group->translate('name') }}</td>
                                    <td>{{ $modifier->formattedAdjustment(app()->getLocale()) }}</td>
                                    <td>
                                        <button type="button"
                                            class="lr-badge {{ $modifier->is_available ? 'lr-badge--active' : 'lr-badge--inactive' }} border-0"
                                            wire:click="toggleStatus({{ $modifier->id }})">
                                            {{ $modifier->is_available ? __('catalog.fields.available') : __('catalog.fields.unavailable') }}
                                        </button>
                                    </td>
                                    <td>
                                        <div class="d-flex justify-content-end gap-2">
                                            <button type="button" class="btn btn-soft btn-sm" wire:click="edit({{ $modifier->id }})">
                                                <i class="bi bi-pencil"></i> {{ __('common.edit') }}
                                            </button>
                                            <button type="button" class="btn btn-outline-danger btn-sm"
                                                wire:click="delete({{ $modifier->id }})"
                                                wire:confirm="{{ __('catalog.modifiers.delete_confirm', ['name' => $modifier->translate('name')]) }}">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">{{ $this->modifiers->links() }}</div>
            @endif
        </div>
    </section>
</div>
