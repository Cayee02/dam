<?php

use App\Enums\AuditEvent;
use App\Models\KitchenStation;
use App\Services\AuditLogger;
use App\Services\TranslationFormService;
use Illuminate\Support\Facades\DB;
use function Livewire\Volt\{computed, layout, state, usesPagination};

layout('layouts.admin');

usesPagination();

state([
    'search' => '',
    'showForm' => false,
    'editingId' => null,
    'name' => ['es' => '', 'en' => '', 'ko' => ''],
    'code' => '',
    'description' => '',
    'is_active' => true,
    'print_enabled' => true,
    'paper_size' => '80',
    'sort_order' => 0,
    'status' => '',
    'statusType' => 'success',
]);

$stations = computed(function () {
    return KitchenStation::query()
        ->with('translations')
        ->when($this->search !== '', fn ($query) => $query->where('code', 'like', '%'.strtoupper($this->search).'%'))
        ->orderBy('sort_order')
        ->orderBy('name')
        ->paginate(12);
});

$create = function (): void {
    $this->reset(['code', 'description', 'is_active', 'print_enabled', 'paper_size', 'sort_order', 'status']);
    $this->name = ['es' => '', 'en' => '', 'ko' => ''];
    $this->is_active = true;
    $this->print_enabled = true;
    $this->paper_size = '80';
    $this->sort_order = 0;
    $this->editingId = null;
    $this->showForm = true;
};

$edit = function (int $id, TranslationFormService $form): void {
    $station = KitchenStation::query()->with('translations')->findOrFail($id);

    $this->name = $form->values($station, 'name', 'name');
    $this->code = $station->code;
    $this->description = '';
    $this->is_active = $station->is_active;
    $this->print_enabled = $station->print_enabled;
    $this->paper_size = $station->paper_size;
    $this->sort_order = $station->sort_order;
    $this->editingId = $station->id;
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
        'name.es' => ['required', 'string', 'max:60'],
        'name.en' => ['nullable', 'string', 'max:60'],
        'name.ko' => ['nullable', 'string', 'max:60'],
        'code' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9_-]+$/', \Illuminate\Validation\Rule::unique('kitchen_stations', 'code')->ignore($this->editingId)],
        'is_active' => ['boolean'],
        'print_enabled' => ['boolean'],
        'paper_size' => ['required', 'in:58,80'],
        'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
    ], [], [
        'name.es' => __('kitchen.fields.name'),
        'code' => __('kitchen.fields.code'),
        'paper_size' => __('kitchen.fields.paper_size'),
    ]);

    $creating = $this->editingId === null;
    $station = $creating ? new KitchenStation() : KitchenStation::query()->findOrFail($this->editingId);
    $oldValues = $creating ? [] : [
        'name' => $station->translate('name'),
        'code' => $station->code,
        'is_active' => $station->is_active,
        'print_enabled' => $station->print_enabled,
    ];

    $nameTranslations = $form->apply($station, 'name', 'name', $this->name);
    $station->code = strtoupper($this->code);
    $station->is_active = (bool) $this->is_active;
    $station->print_enabled = (bool) $this->print_enabled;
    $station->paper_size = $this->paper_size;
    $station->sort_order = (int) $this->sort_order;

    DB::transaction(function () use ($station, $nameTranslations, $creating, $oldValues, $audit): void {
        $station->save();
        $station->syncTranslations(['name' => $nameTranslations]);

        $audit->log(
            AuditEvent::CatalogChanged,
            $station,
            $oldValues,
            [
                'name' => $station->translate('name'),
                'code' => $station->code,
                'is_active' => $station->is_active,
                'print_enabled' => $station->print_enabled,
            ],
            description: ($creating ? 'Kitchen station created: ' : 'Kitchen station updated: ').$station->code,
        );
    });

    $this->status = $creating ? __('kitchen.stations.created') : __('kitchen.stations.updated');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    $this->statusType = 'success';
    $this->showForm = false;
    $this->editingId = null;
};

$delete = function (int $id, AuditLogger $audit): void {
    $station = KitchenStation::query()->findOrFail($id);

    if ($station->tickets()->exists() || $station->products()->exists()) {
        $this->statusType = 'danger';
        $this->status = __('kitchen.stations.title');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }

        return;
    }

    $code = $station->code;
    $station->purgeTranslations();
    $station->delete();

    $audit->log(AuditEvent::CatalogChanged, description: 'Kitchen station deleted: '.$code);

    $this->statusType = 'success';
    $this->status = __('settings.saved');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
};

?>

<div>
    <div class="lr-page-header">
        <div>
            <span class="lr-eyebrow">{{ __('navigation.kitchen') }}</span>
            <h2>{{ __('kitchen.stations.title') }}</h2>
            <p>{{ __('kitchen.stations.subtitle') }}</p>
        </div>
        <button type="button" class="btn btn-primary btn-lg" wire:click="create">
            <i class="bi bi-plus-lg"></i> {{ __('kitchen.stations.new') }}
        </button>
    </div>


    @if ($showForm)
        <section class="lr-card mb-4">
            <div class="lr-card__header">
                <h3>{{ $editingId ? __('kitchen.stations.edit') : __('kitchen.stations.new') }}</h3>
                <button type="button" class="btn btn-soft btn-sm" wire:click="cancelEdit">
                    <i class="bi bi-x-lg"></i> {{ __('common.cancel') }}
                </button>
            </div>
            <div class="lr-card__body">
                <form wire:submit="save">
                    <div class="lr-form-grid">
                        @foreach (config('restaurant.locales') as $code => $locale)
                            <x-translation-field property="name" :locale="$code"
                                :label="$code === 'es' ? __('kitchen.fields.name') : __('catalog.fields.name_'.$code)"
                                :required="$code === 'es'" />
                        @endforeach
                        <div>
                            <label class="form-label" for="station-code">{{ __('kitchen.fields.code') }}</label>
                            <input id="station-code" type="text" wire:model="code" maxlength="20"
                                class="form-control @error('code') is-invalid @enderror" placeholder="COC">
                            @error('code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="form-label" for="station-paper">{{ __('kitchen.fields.paper_size') }}</label>
                            <select id="station-paper" wire:model="paper_size" class="form-select">
                                <option value="58">58 mm</option>
                                <option value="80">80 mm</option>
                            </select>
                        </div>
                        <div>
                            <label class="form-label" for="station-order">{{ __('kitchen.fields.sort_order') }}</label>
                            <input id="station-order" type="number" min="0" max="9999" wire:model="sort_order"
                                class="form-control @error('sort_order') is-invalid @enderror">
                            @error('sort_order') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="form-label">{{ __('common.status') }}</label>
                            <div class="form-check form-switch mt-2">
                                <input id="station-active" class="form-check-input" type="checkbox" role="switch" wire:model="is_active">
                                <label class="form-check-label" for="station-active">{{ __('kitchen.fields.active') }}</label>
                            </div>
                            <div class="form-check form-switch">
                                <input id="station-print" class="form-check-input" type="checkbox" role="switch" wire:model="print_enabled">
                                <label class="form-check-label" for="station-print">{{ __('kitchen.fields.print_enabled') }}</label>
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
                    <label class="form-label" for="station-search">{{ __('common.search') }}</label>
                    <input id="station-search" type="search" wire:model.live.debounce.300ms="search" class="form-control">
                </div>
                <div class="col-12 col-md-4 d-flex align-items-end">
                    <button type="button" class="btn btn-soft w-100" wire:click="clearFilters">{{ __('common.reset') }}</button>
                </div>
            </div>

            @if ($this->stations->isEmpty())
                <div class="lr-empty">
                    <span class="lr-empty__icon"><i class="bi bi-fire"></i></span>
                    <h3>{{ __('kitchen.stations.empty') }}</h3>
                    <p>{{ __('kitchen.stations.empty_hint') }}</p>
                </div>
            @else
                <div class="table-responsive lr-table-responsive">
                    <table class="table lr-table align-middle">
                        <thead>
                            <tr>
                                <th>{{ __('kitchen.fields.name') }}</th>
                                <th>{{ __('kitchen.fields.code') }}</th>
                                <th>{{ __('kitchen.fields.paper_size') }}</th>
                                <th>{{ __('kitchen.fields.print_enabled') }}</th>
                                <th>{{ __('common.status') }}</th>
                                <th class="text-end">{{ __('common.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->stations as $station)
                                <tr wire:key="station-{{ $station->id }}">
                                    <td class="fw-semibold">{{ $station->translate('name') }}</td>
                                    <td><code>{{ $station->code }}</code></td>
                                    <td>{{ $station->paper_size }} mm</td>
                                    <td>{{ $station->print_enabled ? __('common.yes') : __('common.no') }}</td>
                                    <td>
                                        <span class="lr-badge {{ $station->is_active ? 'lr-badge--active' : 'lr-badge--inactive' }}">
                                            {{ $station->is_active ? __('common.active') : __('common.inactive') }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex justify-content-end gap-2">
                                            <button type="button" class="btn btn-soft btn-sm" wire:click="edit({{ $station->id }})">
                                                <i class="bi bi-pencil"></i> {{ __('common.edit') }}
                                            </button>
                                            <button type="button" class="btn btn-outline-danger btn-sm" wire:click="delete({{ $station->id }})"
                                                wire:confirm="{{ __('common.delete') }}: {{ $station->code }}?">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">{{ $this->stations->links() }}</div>
            @endif
        </div>
    </section>
</div>
