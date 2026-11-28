<?php

use App\Enums\AuditEvent;
use App\Models\DiningArea;
use App\Models\DiningTable;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use function Livewire\Volt\{computed, layout, state, usesPagination};

layout('layouts.admin');

usesPagination();

state([
    'search' => '',
    'areaFilter' => '',
    'showForm' => false,
    'editingId' => null,
    'dining_area_id' => '',
    'name' => '',
    'capacity' => 2,
    'sort_order' => 0,
    'is_active' => true,
    'status' => '',
    'statusType' => 'success',
]);

$tables = computed(function () {
    return DiningTable::query()
        ->with(['area', 'activeSession'])
        ->when($this->search !== '', fn ($query) => $query->where('name', 'like', '%'.$this->search.'%'))
        ->when($this->areaFilter !== '', fn ($query) => $query->where('dining_area_id', $this->areaFilter))
        ->orderBy('sort_order')
        ->orderBy('name')
        ->paginate(12);
});

$areas = computed(fn () => DiningArea::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name']));

$create = function (): void {
    $this->reset(['name', 'capacity', 'sort_order', 'is_active', 'status']);
    $this->sort_order = 0;
    $this->dining_area_id = (string) ($this->areas->first()?->id ?? '');
    $this->capacity = 2;
    $this->is_active = true;
    $this->editingId = null;
    $this->showForm = true;
};

$edit = function (int $id): void {
    $table = DiningTable::query()->findOrFail($id);

    $this->dining_area_id = (string) $table->dining_area_id;
    $this->name = $table->name;
    $this->capacity = $table->capacity;
    $this->sort_order = $table->sort_order;
    $this->is_active = $table->is_active;
    $this->editingId = $table->id;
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
    $this->reset(['search', 'areaFilter']);
};

$save = function (AuditLogger $audit) {
    $this->validate([
        'dining_area_id' => ['required', 'exists:dining_areas,id'],
        'name' => ['required', 'string', 'max:40'],
        'capacity' => ['required', 'integer', 'min:1', 'max:50'],
        'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
        'is_active' => ['boolean'],
    ], [], [
        'dining_area_id' => __('dining.fields.area'),
        'name' => __('dining.fields.name'),
        'capacity' => __('dining.fields.capacity'),
    ]);

    $creating = $this->editingId === null;
    $table = $creating ? new DiningTable() : DiningTable::query()->findOrFail($this->editingId);
    $oldValues = $creating ? [] : [
        'name' => $table->name,
        'capacity' => $table->capacity,
        'is_active' => $table->is_active,
    ];

    $table->dining_area_id = (int) $this->dining_area_id;
    $table->name = $this->name;
    $table->capacity = (int) $this->capacity;
    $table->sort_order = (int) $this->sort_order;
    $table->is_active = (bool) $this->is_active;

    DB::transaction(function () use ($table, $creating, $oldValues, $audit): void {
        $table->save();

        $audit->log(
            AuditEvent::CatalogChanged,
            $table,
            $oldValues,
            ['name' => $table->name, 'capacity' => $table->capacity, 'is_active' => $table->is_active],
            description: ($creating ? 'Table created: ' : 'Table updated: ').$table->name,
        );
    });

    $this->status = $creating ? __('dining.tables.created') : __('dining.tables.updated');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    $this->statusType = 'success';
    $this->showForm = false;
    $this->editingId = null;
};

$toggleStatus = function (int $id, AuditLogger $audit): void {
    $table = DiningTable::query()->findOrFail($id);

    if ($table->activeSession()->exists()) {
        $this->statusType = 'danger';
        $this->status = __('dining.errors.table_busy', ['name' => $table->name]);
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }

        return;
    }

    $old = $table->is_active;
    $table->update(['is_active' => ! $old]);

    $audit->log(
        AuditEvent::CatalogChanged,
        $table,
        ['is_active' => $old],
        ['is_active' => $table->is_active],
        description: 'Table availability updated: '.$table->name,
    );

    $this->statusType = 'success';
    $this->status = __('settings.saved');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
};

$delete = function (int $id, AuditLogger $audit): void {
    $table = DiningTable::query()->findOrFail($id);

    if ($table->sessions()->exists()) {
        $this->statusType = 'danger';
        $this->status = __('dining.errors.table_busy', ['name' => $table->name]);
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }

        return;
    }

    $name = $table->name;
    $table->delete();

    $audit->log(AuditEvent::CatalogChanged, description: 'Table deleted: '.$name);

    $this->statusType = 'success';
    $this->status = __('settings.saved');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
};

?>

<div>
    <div class="lr-page-header">
        <div>
            <span class="lr-eyebrow">{{ __('navigation.dining') }}</span>
            <h2>{{ __('dining.tables.title') }}</h2>
            <p>{{ __('dining.tables.subtitle') }}</p>
        </div>
        <div class="lr-inline">
            <a href="{{ route('dining.qr.index') }}" class="btn btn-soft btn-lg">
                <i class="bi bi-qr-code"></i> {{ __('smart_dining.qr.title') }}
            </a>
            <button type="button" class="btn btn-primary btn-lg" wire:click="create">
                <i class="bi bi-plus-lg"></i> {{ __('dining.tables.new') }}
            </button>
        </div>
    </div>


    @if ($showForm)
        <section class="lr-card mb-4">
            <div class="lr-card__header">
                <h3>{{ $editingId ? __('dining.tables.edit') : __('dining.tables.new') }}</h3>
                <button type="button" class="btn btn-soft btn-sm" wire:click="cancelEdit">
                    <i class="bi bi-x-lg"></i> {{ __('common.cancel') }}
                </button>
            </div>
            <div class="lr-card__body">
                <form wire:submit="save">
                    <div class="lr-form-grid">
                        <div>
                            <label class="form-label" for="table-area">{{ __('dining.fields.area') }}</label>
                            <select id="table-area" wire:model="dining_area_id" class="form-select @error('dining_area_id') is-invalid @enderror">
                                <option value="">{{ __('common.all') }}</option>
                                @foreach ($this->areas as $area)
                                    <option value="{{ $area->id }}">{{ $area->name }}</option>
                                @endforeach
                            </select>
                            @error('dining_area_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="form-label" for="table-name">{{ __('dining.fields.name') }}</label>
                            <input id="table-name" type="text" wire:model="name" class="form-control @error('name') is-invalid @enderror" maxlength="40">
                            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="form-label" for="table-capacity">{{ __('dining.fields.capacity') }}</label>
                            <input id="table-capacity" type="number" min="1" max="50" wire:model="capacity"
                                class="form-control @error('capacity') is-invalid @enderror">
                            <div class="form-text">{{ __('dining.tables.capacity_hint') }}</div>
                            @error('capacity') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="form-label" for="table-order">{{ __('dining.fields.sort_order') }}</label>
                            <input id="table-order" type="number" min="0" max="9999" wire:model="sort_order"
                                class="form-control @error('sort_order') is-invalid @enderror">
                            @error('sort_order') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="form-label">{{ __('common.status') }}</label>
                            <div class="form-check form-switch mt-2">
                                <input id="table-active" class="form-check-input" type="checkbox" role="switch" wire:model="is_active">
                                <label class="form-check-label" for="table-active">{{ __('dining.fields.active') }}</label>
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
                <div class="col-12 col-md-5">
                    <label class="form-label" for="table-search">{{ __('common.search') }}</label>
                    <input id="table-search" type="search" wire:model.live.debounce.300ms="search" class="form-control">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label" for="table-filter-area">{{ __('dining.fields.area') }}</label>
                    <select id="table-filter-area" wire:model.live="areaFilter" class="form-select">
                        <option value="">{{ __('common.all') }}</option>
                        @foreach ($this->areas as $area)
                            <option value="{{ $area->id }}">{{ $area->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-3 d-flex align-items-end">
                    <button type="button" class="btn btn-soft w-100" wire:click="clearFilters">
                        <i class="bi bi-arrow-counterclockwise"></i> {{ __('common.reset') }}
                    </button>
                </div>
            </div>

            @if ($this->tables->isEmpty())
                <div class="lr-empty">
                    <span class="lr-empty__icon"><i class="bi bi-grid-3x3"></i></span>
                    <h3>{{ __('dining.tables.empty') }}</h3>
                    <p>{{ __('dining.tables.empty_hint') }}</p>
                </div>
            @else
                <div class="table-responsive lr-table-responsive">
                    <table class="table lr-table align-middle">
                        <thead>
                            <tr>
                                <th>{{ __('dining.fields.name') }}</th>
                                <th>{{ __('dining.fields.area') }}</th>
                                <th>{{ __('dining.fields.capacity') }}</th>
                                <th>{{ __('dining.fields.status') }}</th>
                                <th>{{ __('common.status') }}</th>
                                <th class="text-end">{{ __('common.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->tables as $table)
                                <tr wire:key="table-{{ $table->id }}">
                                    <td class="fw-semibold">{{ $table->name }}</td>
                                    <td class="lr-text-small">{{ $table->area->name }}</td>
                                    <td>{{ $table->capacity }}</td>
                                    <td>
                                        <span class="lr-badge {{ $table->status()->badgeClass() }}">
                                            <i class="bi {{ $table->status()->icon() }}"></i> {{ $table->status()->label() }}
                                        </span>
                                    </td>
                                    <td>
                                        <button type="button"
                                            class="lr-badge {{ $table->is_active ? 'lr-badge--active' : 'lr-badge--inactive' }} border-0"
                                            wire:click="toggleStatus({{ $table->id }})">
                                            {{ $table->is_active ? __('common.active') : __('common.inactive') }}
                                        </button>
                                    </td>
                                    <td>
                                        <div class="d-flex justify-content-end gap-2">
                                            <button type="button" class="btn btn-soft btn-sm" wire:click="edit({{ $table->id }})">
                                                <i class="bi bi-pencil"></i> {{ __('common.edit') }}
                                            </button>
                                            <button type="button" class="btn btn-outline-danger btn-sm"
                                                wire:click="delete({{ $table->id }})"
                                                wire:confirm="{{ __('common.delete') }}: {{ $table->name }}?">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">{{ $this->tables->links() }}</div>
            @endif
        </div>
    </section>
</div>
