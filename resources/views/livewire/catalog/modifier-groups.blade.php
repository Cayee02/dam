<?php

use App\Enums\AuditEvent;
use App\Models\ModifierGroup;
use App\Services\AuditLogger;
use App\Services\TranslationFormService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use function Livewire\Volt\{computed, layout, state, usesPagination};

layout('layouts.admin');

usesPagination();

state([
    'search' => '',
    'showForm' => false,
    'editingId' => null,
    'names' => ['es' => '', 'en' => '', 'ko' => ''],
    'descriptions' => ['es' => '', 'en' => '', 'ko' => ''],
    'is_required' => false,
    'min_selections' => 0,
    'max_selections' => 1,
    'sort_order' => 0,
    'status' => '',
    'statusType' => 'success',
]);

$groups = computed(function () {
    return ModifierGroup::query()
        ->with('translations')
        ->when($this->search !== '', fn ($query) => $query->where('name', 'like', '%'.$this->search.'%'))
        ->orderBy('sort_order')
        ->orderBy('name')
        ->paginate(12);
});

$create = function (): void {
    $this->reset(['names', 'descriptions', 'status']);
    $this->names = ['es' => '', 'en' => '', 'ko' => ''];
    $this->descriptions = ['es' => '', 'en' => '', 'ko' => ''];
    $this->is_required = false;
    $this->min_selections = 0;
    $this->max_selections = 1;
    $this->sort_order = 0;
    $this->editingId = null;
    $this->showForm = true;
};

$edit = function (int $id, TranslationFormService $form): void {
    $group = ModifierGroup::query()->with('translations')->findOrFail($id);

    $this->names = $form->values($group, 'name', 'name');
    $this->descriptions = $form->values($group, 'description', 'description');
    $this->is_required = $group->is_required;
    $this->min_selections = $group->min_selections;
    $this->max_selections = $group->max_selections;
    $this->sort_order = $group->sort_order;
    $this->editingId = $group->id;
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
    $this->validate([
        'names.es' => ['required', 'string', 'max:100'],
        'names.en' => ['nullable', 'string', 'max:100'],
        'names.ko' => ['nullable', 'string', 'max:100'],
        'descriptions.*' => ['nullable', 'string', 'max:500'],
        'is_required' => ['boolean'],
        'min_selections' => ['required', 'integer', 'min:0', 'max:50'],
        'max_selections' => ['required', 'integer', 'min:1', 'max:50'],
        'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
    ]);

    if ($this->is_required && (int) $this->min_selections < 1) {
        throw ValidationException::withMessages(['min_selections' => __('catalog.modifier_groups.required_help')]);
    }

    if ((int) $this->max_selections < (int) $this->min_selections) {
        throw ValidationException::withMessages(['max_selections' => __('catalog.modifier_groups.max_help')]);
    }

    $creating = $this->editingId === null;
    $group = $creating ? new ModifierGroup() : ModifierGroup::query()->findOrFail($this->editingId);
    $oldValues = $creating ? [] : [
        'name' => $group->name,
        'is_required' => $group->is_required,
        'min_selections' => $group->min_selections,
        'max_selections' => $group->max_selections,
    ];

    $nameTranslations = $form->apply($group, 'name', 'name', $this->names);
    $descriptionTranslations = $form->apply($group, 'description', 'description', $this->descriptions);
    $group->description = $this->descriptions['es'] ?: null;
    $group->is_required = (bool) $this->is_required;
    $group->min_selections = (int) $this->min_selections;
    $group->max_selections = (int) $this->max_selections;
    $group->sort_order = (int) $this->sort_order;

    DB::transaction(function () use ($group, $nameTranslations, $descriptionTranslations, $creating, $oldValues, $audit): void {
        $group->save();
        $group->syncTranslations([
            'name' => $nameTranslations,
            'description' => $descriptionTranslations,
        ]);

        $audit->log(
            AuditEvent::CatalogChanged,
            $group,
            $oldValues,
            [
                'name' => $group->name,
                'is_required' => $group->is_required,
                'min_selections' => $group->min_selections,
                'max_selections' => $group->max_selections,
            ],
            description: ($creating ? 'Modifier group created: ' : 'Modifier group updated: ').$group->name,
        );
    });

    $this->status = $creating ? __('catalog.modifier_groups.created') : __('catalog.modifier_groups.updated');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    $this->statusType = 'success';
    $this->showForm = false;
    $this->editingId = null;
};

$delete = function (int $id, AuditLogger $audit): void {
    $group = ModifierGroup::query()->findOrFail($id);
    $name = $group->name;

    $group->products()->detach();
    $group->purgeTranslations();
    $group->delete();

    $audit->log(AuditEvent::CatalogChanged, description: 'Modifier group deleted: '.$name);

    $this->statusType = 'success';
    $this->status = __('settings.saved');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
};

?>

<div>
    <div class="lr-page-header">
        <div>
            <span class="lr-eyebrow">{{ __('navigation.catalog') }}</span>
            <h2>{{ __('catalog.modifier_groups.title') }}</h2>
            <p>{{ __('catalog.modifier_groups.subtitle') }}</p>
        </div>
        <button type="button" class="btn btn-primary btn-lg" wire:click="create">
            <i class="bi bi-plus-lg"></i> {{ __('catalog.modifier_groups.new') }}
        </button>
    </div>


    @if ($showForm)
        <section class="lr-card mb-4">
            <div class="lr-card__header">
                <h3>{{ $editingId ? __('catalog.modifier_groups.edit') : __('catalog.modifier_groups.new') }}</h3>
                <button type="button" class="btn btn-soft btn-sm" wire:click="cancelEdit">
                    <i class="bi bi-x-lg"></i> {{ __('common.cancel') }}
                </button>
            </div>
            <div class="lr-card__body">
                <form wire:submit="save">
                    <div class="lr-form-grid">
                        @foreach (config('restaurant.locales') as $code => $locale)
                            <x-translation-field property="names" :locale="$code"
                                :label="$code === 'es' ? __('catalog.fields.name') : __('catalog.fields.name_'.$code)"
                                :required="$code === 'es'" />
                        @endforeach
                        @foreach (config('restaurant.locales') as $code => $locale)
                            <x-translation-field property="descriptions" :locale="$code" type="textarea"
                                :label="$code === 'es' ? __('catalog.fields.description') : __('catalog.fields.description_'.$code)" />
                        @endforeach
                        <div>
                            <label class="form-label" for="group-min">{{ __('catalog.fields.min') }}</label>
                            <input id="group-min" type="number" min="0" max="50" wire:model="min_selections"
                                class="form-control @error('min_selections') is-invalid @enderror">
                            <div class="form-text">{{ __('catalog.modifier_groups.min_help') }}</div>
                            @error('min_selections') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="form-label" for="group-max">{{ __('catalog.fields.max') }}</label>
                            <input id="group-max" type="number" min="1" max="50" wire:model="max_selections"
                                class="form-control @error('max_selections') is-invalid @enderror">
                            <div class="form-text">{{ __('catalog.modifier_groups.max_help') }}</div>
                            @error('max_selections') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="form-label" for="group-order">{{ __('catalog.fields.sort_order') }}</label>
                            <input id="group-order" type="number" min="0" max="9999" wire:model="sort_order"
                                class="form-control @error('sort_order') is-invalid @enderror">
                            @error('sort_order') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="form-label">{{ __('catalog.fields.required') }}</label>
                            <div class="form-check form-switch mt-2">
                                <input id="group-required" class="form-check-input" type="checkbox" role="switch" wire:model="is_required">
                                <label class="form-check-label" for="group-required">{{ __('catalog.fields.required') }}</label>
                            </div>
                            <div class="form-text">{{ __('catalog.modifier_groups.required_help') }}</div>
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
                    <label class="form-label" for="group-search">{{ __('common.search') }}</label>
                    <input id="group-search" type="search" wire:model.live.debounce.300ms="search"
                        placeholder="{{ __('catalog.products.search_placeholder') }}" class="form-control">
                </div>
                <div class="col-12 col-md-4 d-flex align-items-end">
                    <button type="button" class="btn btn-soft w-100" wire:click="clearFilters">
                        <i class="bi bi-arrow-counterclockwise"></i> {{ __('common.reset') }}
                    </button>
                </div>
            </div>

            @if ($this->groups->isEmpty())
                <div class="lr-empty">
                    <span class="lr-empty__icon"><i class="bi bi-list-check"></i></span>
                    <h3>{{ __('catalog.modifier_groups.empty') }}</h3>
                    <p>{{ __('catalog.modifier_groups.empty_hint') }}</p>
                </div>
            @else
                <div class="table-responsive lr-table-responsive">
                    <table class="table lr-table align-middle">
                        <thead>
                            <tr>
                                <th>{{ __('catalog.fields.name') }}</th>
                                <th>{{ __('catalog.fields.min') }} / {{ __('catalog.fields.max') }}</th>
                                <th>{{ __('catalog.fields.required') }}</th>
                                <th>{{ __('catalog.fields.sort_order') }}</th>
                                <th class="text-end">{{ __('common.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->groups as $group)
                                <tr wire:key="modifier-group-{{ $group->id }}">
                                    <td>
                                        <div class="fw-semibold">{{ $group->translate('name') }}</div>
                                        <div class="lr-text-small lr-text-muted">{{ \Illuminate\Support\Str::limit($group->translate('description'), 60) }}</div>
                                    </td>
                                    <td>{{ $group->min_selections }} / {{ $group->max_selections }}</td>
                                    <td>
                                        <span class="lr-badge {{ $group->is_required ? 'lr-badge--active' : '' }}">
                                            {{ $group->is_required ? __('common.yes') : __('common.no') }}
                                        </span>
                                    </td>
                                    <td>{{ $group->sort_order }}</td>
                                    <td>
                                        <div class="d-flex justify-content-end gap-2">
                                            <button type="button" class="btn btn-soft btn-sm" wire:click="edit({{ $group->id }})">
                                                <i class="bi bi-pencil"></i> {{ __('common.edit') }}
                                            </button>
                                            <button type="button" class="btn btn-outline-danger btn-sm"
                                                wire:click="delete({{ $group->id }})"
                                                wire:confirm="{{ __('catalog.modifier_groups.delete_confirm', ['name' => $group->translate('name')]) }}">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">{{ $this->groups->links() }}</div>
            @endif
        </div>
    </section>
</div>
