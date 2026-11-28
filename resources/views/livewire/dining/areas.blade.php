<?php

use App\Enums\AuditEvent;
use App\Models\DiningArea;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use function Livewire\Volt\{computed, layout, state, usesPagination};

layout('layouts.admin');

usesPagination();

state([
    'search' => '',
    'showForm' => false,
    'editingId' => null,
    'name' => '',
    'description' => '',
    'sort_order' => 0,
    'is_active' => true,
    'status' => '',
    'statusType' => 'success',
]);

$areas = computed(function () {
    return DiningArea::query()
        ->withCount('tables')
        ->when($this->search !== '', fn ($query) => $query->where('name', 'like', '%'.$this->search.'%'))
        ->orderBy('sort_order')
        ->orderBy('name')
        ->paginate(12);
});

$create = function (): void {
    $this->reset(['name', 'description', 'sort_order', 'is_active', 'status']);
    $this->sort_order = 0;
    $this->is_active = true;
    $this->editingId = null;
    $this->showForm = true;
};

$edit = function (int $id): void {
    $area = DiningArea::query()->findOrFail($id);

    $this->name = $area->name;
    $this->description = $area->description ?? '';
    $this->sort_order = $area->sort_order;
    $this->is_active = $area->is_active;
    $this->editingId = $area->id;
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
    $this->validate([
        'name' => ['required', 'string', 'max:60'],
        'description' => ['nullable', 'string', 'max:255'],
        'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
        'is_active' => ['boolean'],
    ], [], [
        'name' => __('dining.fields.name'),
    ]);

    $creating = $this->editingId === null;
    $area = $creating ? new DiningArea() : DiningArea::query()->findOrFail($this->editingId);
    $oldValues = $creating ? [] : [
        'name' => $area->name,
        'is_active' => $area->is_active,
    ];

    $area->name = $this->name;
    $area->description = $this->description ?: null;
    $area->sort_order = (int) $this->sort_order;
    $area->is_active = (bool) $this->is_active;

    DB::transaction(function () use ($area, $creating, $oldValues, $audit): void {
        $area->save();

        $audit->log(
            AuditEvent::CatalogChanged,
            $area,
            $oldValues,
            ['name' => $area->name, 'is_active' => $area->is_active],
            description: ($creating ? 'Dining area created: ' : 'Dining area updated: ').$area->name,
        );
    });

    $this->status = $creating ? __('dining.areas.created') : __('dining.areas.updated');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    $this->statusType = 'success';
    $this->showForm = false;
    $this->editingId = null;
};

$delete = function (int $id, AuditLogger $audit): void {
    $area = DiningArea::query()->findOrFail($id);

    if ($area->tables()->exists()) {
        $this->statusType = 'danger';
        $this->status = __('dining.errors.target_required');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }

        return;
    }

    $name = $area->name;
    $area->delete();

    $audit->log(AuditEvent::CatalogChanged, description: 'Dining area deleted: '.$name);

    $this->statusType = 'success';
    $this->status = __('settings.saved');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
};

?>

<div>
    <div class="lr-page-header">
        <div>
            <span class="lr-eyebrow">{{ __('navigation.dining') }}</span>
            <h2>{{ __('dining.areas.title') }}</h2>
            <p>{{ __('dining.areas.subtitle') }}</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('dining.tables.index') }}" class="btn btn-soft btn-lg">
                <i class="bi bi-layout-three-columns"></i> {{ __('navigation.tables') }}
            </a>
            <button type="button" class="btn btn-primary btn-lg" wire:click="create">
                <i class="bi bi-plus-lg"></i> {{ __('dining.areas.new') }}
            </button>
        </div>
    </div>


    @if ($showForm)
        <section class="lr-card mb-4">
            <div class="lr-card__header">
                <h3>{{ $editingId ? __('dining.areas.edit') : __('dining.areas.new') }}</h3>
                <button type="button" class="btn btn-soft btn-sm" wire:click="cancelEdit">
                    <i class="bi bi-x-lg"></i> {{ __('common.cancel') }}
                </button>
            </div>
            <div class="lr-card__body">
                <form wire:submit="save">
                    <div class="lr-form-grid">
                        <div>
                            <label class="form-label" for="area-name">{{ __('dining.fields.name') }}</label>
                            <input id="area-name" type="text" wire:model="name"
                                class="form-control @error('name') is-invalid @enderror" maxlength="60">
                            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="form-label" for="area-order">{{ __('dining.fields.sort_order') }}</label>
                            <input id="area-order" type="number" min="0" max="9999" wire:model="sort_order"
                                class="form-control @error('sort_order') is-invalid @enderror">
                            @error('sort_order') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="is-full">
                            <label class="form-label" for="area-description">{{ __('dining.fields.description') }}</label>
                            <textarea id="area-description" wire:model="description" rows="2" class="form-control"></textarea>
                        </div>
                        <div>
                            <label class="form-label">{{ __('common.status') }}</label>
                            <div class="form-check form-switch mt-2">
                                <input id="area-active" class="form-check-input" type="checkbox" role="switch" wire:model="is_active">
                                <label class="form-check-label" for="area-active">{{ __('dining.fields.active') }}</label>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex justify-content-end gap-2 mt-3">
                        <button type="button" class="btn btn-soft" wire:click="cancelEdit">{{ __('common.cancel') }}</button>
                        <button type="submit" class="btn btn-primary">{{ __('common.save') }}</button>
                    </div>
                </form>
            </div>
        </section>
    @endif

    <section class="lr-card">
        <div class="lr-card__body">
            <div class="row g-2 mb-4">
                <div class="col-12 col-md-8">
                    <label class="form-label" for="area-search">{{ __('common.search') }}</label>
                    <input id="area-search" type="search" wire:model.live.debounce.300ms="search" class="form-control">
                </div>
                <div class="col-12 col-md-4 d-flex align-items-end">
                    <button type="button" class="btn btn-soft w-100" wire:click="clearFilters">
                        <i class="bi bi-arrow-counterclockwise"></i> {{ __('common.reset') }}
                    </button>
                </div>
            </div>

            @if ($this->areas->isEmpty())
                <div class="lr-empty">
                    <span class="lr-empty__icon"><i class="bi bi-grid-3x3"></i></span>
                    <h3>{{ __('dining.areas.empty') }}</h3>
                    <p>{{ __('dining.areas.empty_hint') }}</p>
                </div>
            @else
                <div class="table-responsive lr-table-responsive">
                    <table class="table lr-table align-middle">
                        <thead>
                            <tr>
                                <th>{{ __('dining.fields.name') }}</th>
                                <th>{{ __('navigation.tables') }}</th>
                                <th>{{ __('dining.fields.sort_order') }}</th>
                                <th>{{ __('common.status') }}</th>
                                <th class="text-end">{{ __('common.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->areas as $area)
                                <tr wire:key="area-{{ $area->id }}">
                                    <td class="fw-semibold">{{ $area->name }}</td>
                                    <td>{{ $area->tables_count }}</td>
                                    <td>{{ $area->sort_order }}</td>
                                    <td>
                                        <span class="lr-badge {{ $area->is_active ? 'lr-badge--active' : 'lr-badge--inactive' }}">
                                            {{ $area->is_active ? __('common.active') : __('common.inactive') }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex justify-content-end gap-2">
                                            <button type="button" class="btn btn-soft btn-sm" wire:click="edit({{ $area->id }})">
                                                <i class="bi bi-pencil"></i> {{ __('common.edit') }}
                                            </button>
                                            <button type="button" class="btn btn-outline-danger btn-sm"
                                                wire:click="delete({{ $area->id }})"
                                                wire:confirm="{{ __('common.delete') }}: {{ $area->name }}?">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">{{ $this->areas->links() }}</div>
            @endif
        </div>
    </section>
</div>
