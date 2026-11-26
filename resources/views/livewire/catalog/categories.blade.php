<?php

use App\Enums\AuditEvent;
use App\Models\Category;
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
    'sort_order' => 0,
    'is_active' => true,
    'status' => '',
    'statusType' => 'success',
]);

$categories = computed(function () {
    return Category::query()
        ->with('translations')
        ->when($this->search !== '', fn ($query) => $query->where('name', 'like', '%'.$this->search.'%'))
        ->orderBy('sort_order')
        ->orderBy('name')
        ->paginate(12);
});

$create = function (TranslationFormService $form): void {
    $this->reset(['names', 'descriptions', 'status']);
    $this->names = ['es' => '', 'en' => '', 'ko' => ''];
    $this->descriptions = ['es' => '', 'en' => '', 'ko' => ''];
    $this->sort_order = 0;
    $this->is_active = true;
    $this->editingId = null;
    $this->showForm = true;
};

$edit = function (int $id, TranslationFormService $form): void {
    $category = Category::query()->with('translations')->findOrFail($id);

    $this->names = $form->values($category, 'name', 'name');
    $this->descriptions = $form->values($category, 'description', 'description');
    $this->sort_order = $category->sort_order;
    $this->is_active = $category->is_active;
    $this->editingId = $category->id;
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
        'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
        'is_active' => ['boolean'],
    ], [], [
        'names.es' => __('catalog.fields.name'),
        'sort_order' => __('catalog.fields.sort_order'),
    ]);

    $creating = $this->editingId === null;
    $category = $creating ? new Category() : Category::query()->findOrFail($this->editingId);
    $oldValues = $creating ? [] : [
        'name' => $category->name,
        'sort_order' => $category->sort_order,
        'is_active' => $category->is_active,
    ];

    $nameTranslations = $form->apply($category, 'name', 'name', $this->names);
    $descriptionTranslations = $form->apply($category, 'description', 'description', $this->descriptions);
    $category->description = $this->descriptions['es'] ?: null;
    $category->sort_order = (int) $this->sort_order;
    $category->is_active = (bool) $this->is_active;

    DB::transaction(function () use ($category, $nameTranslations, $descriptionTranslations, $creating, $oldValues, $audit): void {
        $category->save();
        $category->syncTranslations([
            'name' => $nameTranslations,
            'description' => $descriptionTranslations,
        ]);

        $audit->log(
            AuditEvent::CatalogChanged,
            $category,
            $oldValues,
            [
                'name' => $category->name,
                'sort_order' => $category->sort_order,
                'is_active' => $category->is_active,
            ],
            description: ($creating ? 'Category created: ' : 'Category updated: ').$category->name,
        );
    });

    $this->status = $creating ? __('catalog.categories.created') : __('catalog.categories.updated');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    $this->statusType = 'success';
    $this->showForm = false;
    $this->editingId = null;
};

$toggleStatus = function (int $id, AuditLogger $audit): void {
    $category = Category::query()->findOrFail($id);
    $old = $category->is_active;
    $category->update(['is_active' => ! $old]);

    $audit->log(
        AuditEvent::CatalogChanged,
        $category,
        ['is_active' => $old],
        ['is_active' => $category->is_active],
        description: 'Category visibility updated: '.$category->name,
    );

    $this->statusType = 'success';
    $this->status = __('settings.saved');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
};

$delete = function (int $id, AuditLogger $audit): void {
    $category = Category::query()->findOrFail($id);

    if ($category->products()->exists()) {
        $this->statusType = 'danger';
        $this->status = __('catalog.categories.has_products');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }

        return;
    }

    $name = $category->name;
    $category->purgeTranslations();
    $category->delete();

    $audit->log(AuditEvent::CatalogChanged, description: 'Category deleted: '.$name);

    $this->statusType = 'success';
    $this->status = __('settings.saved');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
};

?>

<div>
    <div class="lr-page-header">
        <div>
            <span class="lr-eyebrow">{{ __('navigation.catalog') }}</span>
            <h2>{{ __('catalog.categories.title') }}</h2>
            <p>{{ __('catalog.categories.subtitle') }}</p>
        </div>
        <button type="button" class="btn btn-primary btn-lg" wire:click="create">
            <i class="bi bi-plus-lg"></i> {{ __('catalog.categories.new') }}
        </button>
    </div>


    @if ($showForm)
        <section class="lr-card mb-4">
            <div class="lr-card__header">
                <h3>{{ $editingId ? __('catalog.categories.edit') : __('catalog.categories.new') }}</h3>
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
                            <label class="form-label" for="category-order">{{ __('catalog.fields.sort_order') }}</label>
                            <input id="category-order" type="number" min="0" max="9999" wire:model="sort_order"
                                class="form-control @error('sort_order') is-invalid @enderror">
                            @error('sort_order') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="form-label">{{ __('common.status') }}</label>
                            <div class="form-check form-switch mt-2">
                                <input id="category-active" class="form-check-input" type="checkbox" role="switch" wire:model="is_active">
                                <label class="form-check-label" for="category-active">{{ __('catalog.fields.active') }}</label>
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
                <div class="col-12 col-md-8">
                    <label class="form-label" for="category-search">{{ __('common.search') }}</label>
                    <input id="category-search" type="search" wire:model.live.debounce.300ms="search"
                        placeholder="{{ __('catalog.products.search_placeholder') }}" class="form-control">
                </div>
                <div class="col-12 col-md-4 d-flex align-items-end">
                    <button type="button" class="btn btn-soft w-100" wire:click="clearFilters">
                        <i class="bi bi-arrow-counterclockwise"></i> {{ __('common.reset') }}
                    </button>
                </div>
            </div>

            @if ($this->categories->isEmpty())
                <div class="lr-empty">
                    <span class="lr-empty__icon"><i class="bi bi-tags"></i></span>
                    <h3>{{ __('catalog.categories.empty') }}</h3>
                    <p>{{ __('catalog.categories.empty_hint') }}</p>
                </div>
            @else
                <div class="table-responsive lr-table-responsive">
                    <table class="table lr-table align-middle">
                        <thead>
                            <tr>
                                <th>{{ __('catalog.fields.name') }}</th>
                                <th>{{ __('catalog.fields.description') }}</th>
                                <th>{{ __('catalog.fields.sort_order') }}</th>
                                <th>{{ __('common.status') }}</th>
                                <th class="text-end">{{ __('common.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->categories as $category)
                                <tr wire:key="category-{{ $category->id }}">
                                    <td class="fw-semibold">{{ $category->translate('name') }}</td>
                                    <td class="lr-text-small lr-text-muted">{{ $category->translate('description') ?: '—' }}</td>
                                    <td>{{ $category->sort_order }}</td>
                                    <td>
                                        <button type="button"
                                            class="lr-badge {{ $category->is_active ? 'lr-badge--active' : 'lr-badge--inactive' }} border-0"
                                            wire:click="toggleStatus({{ $category->id }})">
                                            {{ $category->is_active ? __('catalog.fields.active') : __('common.inactive') }}
                                        </button>
                                    </td>
                                    <td>
                                        <div class="d-flex justify-content-end gap-2">
                                            <button type="button" class="btn btn-soft btn-sm" wire:click="edit({{ $category->id }})">
                                                <i class="bi bi-pencil"></i> {{ __('common.edit') }}
                                            </button>
                                            <button type="button" class="btn btn-outline-danger btn-sm"
                                                wire:click="delete({{ $category->id }})"
                                                wire:confirm="{{ __('catalog.categories.delete_confirm', ['name' => $category->translate('name')]) }}">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">{{ $this->categories->links() }}</div>
            @endif
        </div>
    </section>
</div>
