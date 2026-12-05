<?php

use App\Enums\AuditEvent;
use App\Enums\Currency;
use App\Models\Category;
use App\Models\ModifierGroup;
use App\Models\Product;
use App\Models\RestaurantProfile;
use App\Services\AuditLogger;
use App\Services\TranslationFormService;
use App\Support\Quantity;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use function Livewire\Volt\{computed, layout, state, usesFileUploads, usesPagination};

layout('layouts.admin');

usesFileUploads();
usesPagination();

state([
    'search' => '',
    'categoryFilter' => '',
    'availableFilter' => '',
    'showForm' => false,
    'editingId' => null,
    'category_id' => '',
    'menu_code' => '',
    'names' => ['es' => '', 'en' => '', 'ko' => ''],
    'descriptions' => ['es' => '', 'en' => '', 'ko' => ''],
    'price' => '',
    'currency' => 'PYG',
    'cost' => '',
    'stock_quantity' => '',
    'unit' => '',
    'track_inventory' => false,
    'is_available' => true,
    'sort_order' => 0,
    'modifier_group_ids' => [],
    'image' => null,
    'status' => '',
    'statusType' => 'success',
]);

$products = computed(function () {
    return Product::query()
        ->with(['category.translations', 'translations'])
        ->when($this->search !== '', fn ($query) => $query->where(fn ($sub) => $sub
            ->where('name', 'like', '%'.$this->search.'%')
            ->orWhere('menu_code', 'like', '%'.$this->search.'%')))
        ->when($this->categoryFilter !== '', fn ($query) => $query->where('category_id', $this->categoryFilter))
        ->when($this->availableFilter !== '', fn ($query) => $query->where('is_available', $this->availableFilter === 'available'))
        ->orderBy('sort_order')
        ->orderBy('name')
        ->paginate(12);
});

$categories = computed(fn () => Category::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name']));
$modifierGroups = computed(fn () => ModifierGroup::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name']));
$editingProduct = computed(fn () => $this->editingId ? Product::query()->with('translations')->find($this->editingId) : null);

$create = function (TranslationFormService $form): void {
    $this->reset(['names', 'descriptions', 'status', 'menu_code']);
    $this->names = ['es' => '', 'en' => '', 'ko' => ''];
    $this->descriptions = ['es' => '', 'en' => '', 'ko' => ''];
    $this->category_id = (string) ($this->categories->first()?->id ?? '');
    $this->currency = RestaurantProfile::current()->base_currency->value;
    $this->price = '';
    $this->cost = '';
    $this->stock_quantity = '';
    $this->unit = '';
    $this->track_inventory = false;
    $this->is_available = true;
    $this->sort_order = 0;
    $this->modifier_group_ids = [];
    $this->image = null;
    $this->editingId = null;
    $this->showForm = true;
};

$edit = function (int $id, TranslationFormService $form): void {
    $product = Product::query()->with(['translations', 'modifierGroups'])->findOrFail($id);

    $this->names = $form->values($product, 'name', 'name');
    $this->descriptions = $form->values($product, 'description', 'description');
    $this->category_id = (string) $product->category_id;
    $this->menu_code = (string) ($product->menu_code ?? '');
    $this->price = rtrim(rtrim($product->price, '0'), '.');
    $this->currency = $product->currency->value;
    $this->cost = $product->cost ? rtrim(rtrim($product->cost, '0'), '.') : '';
    $this->stock_quantity = $product->stock_quantity ? Quantity::format($product->stock_quantity) : '';
    $this->unit = $product->unit ?? '';
    $this->track_inventory = $product->track_inventory;
    $this->is_available = $product->is_available;
    $this->sort_order = $product->sort_order;
    $this->modifier_group_ids = $product->modifierGroups->pluck('id')->map(fn ($id) => (string) $id)->all();
    $this->image = null;
    $this->editingId = $product->id;
    $this->status = '';
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    $this->showForm = true;
};

$cancelEdit = function (): void {
    $this->showForm = false;
    $this->editingId = null;
    $this->image = null;
    $this->status = '';
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
};

$clearFilters = function (): void {
    $this->reset(['search', 'categoryFilter', 'availableFilter']);
};

$save = function (TranslationFormService $form, AuditLogger $audit) {
    $currencyValues = implode(',', array_column(Currency::cases(), 'value'));
    $mimes = implode(',', config('restaurant.uploads.logo_mimes', []));

    $this->validate([
        'category_id' => ['required', 'exists:categories,id'],
        'menu_code' => [
            'nullable',
            'string',
            'max:20',
            Rule::unique('products', 'menu_code')->when(
                $this->editingId,
                fn ($rule, int $id) => $rule->ignore($id),
            ),
        ],
        'names.es' => ['required', 'string', 'max:100'],
        'names.en' => ['nullable', 'string', 'max:100'],
        'names.ko' => ['nullable', 'string', 'max:100'],
        'descriptions.*' => ['nullable', 'string', 'max:1000'],
        'price' => ['required', 'numeric', 'min:0', 'regex:/^\d{1,14}(\.\d{1,4})?$/'],
        'currency' => ['required', 'in:'.$currencyValues],
        'cost' => ['nullable', 'numeric', 'min:0', 'regex:/^\d{1,14}(\.\d{1,4})?$/'],
        'stock_quantity' => ['nullable', 'numeric', 'min:0', 'regex:/^\d{1,14}(\.\d{1,4})?$/'],
        'unit' => ['nullable', 'string', 'max:30'],
        'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
        'modifier_group_ids' => ['array'],
        'modifier_group_ids.*' => ['exists:modifier_groups,id'],
        'image' => ['nullable', 'image', 'mimes:'.$mimes, 'max:'.config('restaurant.uploads.logo_max_kb', 2048)],
    ], [], [
        'category_id' => __('catalog.fields.category'),
        'menu_code' => __('catalog.fields.menu_code'),
        'names.es' => __('catalog.fields.name'),
        'price' => __('catalog.fields.price'),
        'currency' => __('catalog.fields.currency'),
        'image' => __('catalog.fields.image'),
    ]);

    $creating = $this->editingId === null;
    $product = $creating ? new Product() : Product::query()->findOrFail($this->editingId);
    $oldValues = $creating ? [] : [
        'name' => $product->name,
        'menu_code' => $product->menu_code,
        'price' => $product->price,
        'currency' => $product->currency->value,
        'is_available' => $product->is_available,
    ];

    $nameTranslations = $form->apply($product, 'name', 'name', $this->names);
    $descriptionTranslations = $form->apply($product, 'description', 'description', $this->descriptions);

    $product->category_id = (int) $this->category_id;
    $product->menu_code = $this->menu_code !== '' && $this->menu_code !== null
        ? strtoupper(trim($this->menu_code))
        : null;
    $product->description = $this->descriptions['es'] ?: null;
    $product->price = BigDecimal::of($this->price)->toScale(4, RoundingMode::HalfUp)->__toString();
    $product->currency = Currency::from($this->currency);
    $product->cost = $this->cost !== '' && $this->cost !== null
        ? BigDecimal::of($this->cost)->toScale(4, RoundingMode::HalfUp)->__toString()
        : null;
    $product->stock_quantity = $this->stock_quantity !== '' && $this->stock_quantity !== null
        ? BigDecimal::of($this->stock_quantity)->toScale(4, RoundingMode::HalfUp)->__toString()
        : null;
    $product->unit = $this->unit ?: null;
    $product->track_inventory = (bool) $this->track_inventory;
    $product->is_available = (bool) $this->is_available;
    $product->sort_order = (int) $this->sort_order;

    $imagePath = $product->image_path;

    if ($this->image) {
        $newPath = $this->image->store('catalog/products', 'public');

        if ($imagePath && Storage::disk('public')->exists($imagePath)) {
            Storage::disk('public')->delete($imagePath);
        }

        $imagePath = $newPath;
    }

    $product->image_path = $imagePath;

    DB::transaction(function () use ($product, $nameTranslations, $descriptionTranslations, $creating, $oldValues, $audit): void {
        $product->save();
        $product->syncTranslations([
            'name' => $nameTranslations,
            'description' => $descriptionTranslations,
        ]);
        $product->modifierGroups()->sync($this->modifier_group_ids);

        $audit->log(
            AuditEvent::CatalogChanged,
            $product,
            $oldValues,
            [
                'name' => $product->name,
                'menu_code' => $product->menu_code,
                'price' => $product->price,
                'currency' => $product->currency->value,
                'is_available' => $product->is_available,
            ],
            description: ($creating ? 'Product created: ' : 'Product updated: ').$product->name,
        );
    });

    $this->status = $creating ? __('catalog.products.created') : __('catalog.products.updated');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    $this->statusType = 'success';
    $this->showForm = false;
    $this->editingId = null;
    $this->image = null;
};

$toggleStatus = function (int $id, AuditLogger $audit): void {
    $product = Product::query()->findOrFail($id);
    $old = $product->is_available;
    $product->update(['is_available' => ! $old]);

    $audit->log(
        AuditEvent::CatalogChanged,
        $product,
        ['is_available' => $old],
        ['is_available' => $product->is_available],
        description: 'Product availability updated: '.$product->name,
    );

    $this->statusType = 'success';
    $this->status = __('settings.saved');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
};

$delete = function (int $id, AuditLogger $audit): void {
    $product = Product::query()->findOrFail($id);
    $name = $product->name;

    if ($product->image_path && Storage::disk('public')->exists($product->image_path)) {
        Storage::disk('public')->delete($product->image_path);
    }

    $product->modifierGroups()->detach();
    $product->purgeTranslations();
    $product->delete();

    $audit->log(AuditEvent::CatalogChanged, description: 'Product deleted: '.$name);

    $this->statusType = 'success';
    $this->status = __('settings.saved');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
};

?>

<div>
    <div class="lr-page-header">
        <div>
            <span class="lr-eyebrow">{{ __('navigation.catalog') }}</span>
            <h2>{{ __('catalog.products.title') }}</h2>
            <p>{{ __('catalog.products.subtitle') }}</p>
        </div>
        <button type="button" class="btn btn-primary btn-lg" wire:click="create">
            <i class="bi bi-plus-lg"></i> {{ __('catalog.products.new') }}
        </button>
    </div>


    @if ($showForm)
        <section class="lr-card mb-4">
            <div class="lr-card__header">
                <h3>{{ $editingId ? __('catalog.products.edit') : __('catalog.products.new') }}</h3>
                <button type="button" class="btn btn-soft btn-sm" wire:click="cancelEdit">
                    <i class="bi bi-x-lg"></i> {{ __('common.cancel') }}
                </button>
            </div>
            <div class="lr-card__body">
                <form wire:submit="save" class="d-grid gap-3">
                    <section class="lr-form-section">
                        <div class="lr-form-section__header">
                            <span class="lr-form-section__icon"><i class="bi bi-card-text"></i></span>
                            <div>
                                <h3>{{ __('catalog.fields.name') }}</h3>
                                <p>{{ __('catalog.translations.hint') }}</p>
                            </div>
                        </div>
                        <div class="lr-form-grid">
                            <div>
                                <label class="form-label" for="product-category">{{ __('catalog.fields.category') }}</label>
                                <select id="product-category" wire:model="category_id" class="form-select @error('category_id') is-invalid @enderror">
                                    <option value="">{{ __('catalog.products.all_categories') }}</option>
                                    @foreach ($this->categories as $category)
                                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                                    @endforeach
                                </select>
                                @error('category_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div>
                                <label class="form-label" for="product-order">{{ __('catalog.fields.sort_order') }}</label>
                                <input id="product-order" type="number" min="0" max="9999" wire:model="sort_order"
                                    class="form-control @error('sort_order') is-invalid @enderror">
                                @error('sort_order') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div>
                                <label class="form-label" for="product-menu-code">{{ __('catalog.fields.menu_code') }}</label>
                                <input id="product-menu-code" type="text" maxlength="20" wire:model="menu_code"
                                    placeholder="20, 20B, A-12" class="form-control @error('menu_code') is-invalid @enderror">
                                <div class="form-text">{{ __('catalog.fields.menu_code_hint') }}</div>
                                @error('menu_code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            @foreach (config('restaurant.locales') as $code => $locale)
                                <x-translation-field property="names" :locale="$code"
                                    :label="$code === 'es' ? __('catalog.fields.name') : __('catalog.fields.name_'.$code)"
                                    :required="$code === 'es'" />
                            @endforeach
                            @foreach (config('restaurant.locales') as $code => $locale)
                                <x-translation-field property="descriptions" :locale="$code" type="textarea"
                                    :label="$code === 'es' ? __('catalog.fields.description') : __('catalog.fields.description_'.$code)" />
                            @endforeach
                        </div>
                    </section>

                    <section class="lr-form-section">
                        <div class="lr-form-section__header">
                            <span class="lr-form-section__icon"><i class="bi bi-cash-stack"></i></span>
                            <div>
                                <h3>{{ __('catalog.fields.price') }}</h3>
                                <p>{{ __('catalog.products.price_help') }}</p>
                            </div>
                        </div>
                        <div class="lr-form-grid">
                            <div>
                                <label class="form-label" for="product-price">{{ __('catalog.fields.price') }}</label>
                                <input id="product-price" type="text" inputmode="decimal" wire:model="price"
                                    class="form-control @error('price') is-invalid @enderror" placeholder="0.00">
                                @error('price') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div>
                                <label class="form-label" for="product-currency">{{ __('catalog.fields.currency') }}</label>
                                <select id="product-currency" wire:model="currency" class="form-select @error('currency') is-invalid @enderror">
                                    @foreach (Currency::options() as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('currency') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div>
                                <label class="form-label" for="product-cost">{{ __('catalog.fields.cost') }}</label>
                                <input id="product-cost" type="text" inputmode="decimal" wire:model="cost"
                                    class="form-control @error('cost') is-invalid @enderror">
                                @error('cost') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div>
                                <label class="form-label" for="product-stock">{{ __('catalog.fields.stock') }}</label>
                                <input id="product-stock" type="text" inputmode="decimal" wire:model="stock_quantity"
                                    class="form-control @error('stock_quantity') is-invalid @enderror">
                                @error('stock_quantity') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div>
                                <label class="form-label" for="product-unit">{{ __('catalog.fields.unit') }}</label>
                                <input id="product-unit" type="text" wire:model="unit" class="form-control" maxlength="30">
                            </div>
                            <div>
                                <label class="form-label">{{ __('common.status') }}</label>
                                <div class="form-check form-switch mt-2">
                                    <input id="product-available" class="form-check-input" type="checkbox" role="switch" wire:model="is_available">
                                    <label class="form-check-label" for="product-available">{{ __('catalog.fields.available') }}</label>
                                </div>
                                <div class="form-check form-switch">
                                    <input id="product-track" class="form-check-input" type="checkbox" role="switch" wire:model="track_inventory">
                                    <label class="form-check-label" for="product-track">{{ __('catalog.fields.track_inventory') }}</label>
                                </div>
                            </div>
                        </div>
                        <p class="form-text mt-3 mb-0">{{ __('catalog.products.inventory_help') }}</p>
                    </section>

                    <section class="lr-form-section">
                        <div class="lr-form-section__header">
                            <span class="lr-form-section__icon"><i class="bi bi-list-check"></i></span>
                            <div>
                                <h3>{{ __('catalog.fields.modifier_groups') }}</h3>
                                <p>{{ __('catalog.products.modifiers_help') }}</p>
                            </div>
                        </div>
                        <div class="row g-2">
                            @forelse ($this->modifierGroups as $group)
                                <div class="col-12 col-md-6 col-xl-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" value="{{ $group->id }}"
                                            wire:model="modifier_group_ids" id="group-{{ $group->id }}">
                                        <label class="form-check-label" for="group-{{ $group->id }}">
                                            {{ $group->translate('name') }}
                                        </label>
                                    </div>
                                </div>
                            @empty
                                <div class="col-12 lr-text-small lr-text-muted">{{ __('catalog.modifier_groups.empty_hint') }}</div>
                            @endforelse
                        </div>
                        @error('modifier_group_ids.*') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </section>

                    <section class="lr-form-section">
                        <div class="lr-form-section__header">
                            <span class="lr-form-section__icon"><i class="bi bi-image"></i></span>
                            <div>
                                <h3>{{ __('catalog.fields.image') }}</h3>
                                <p>{{ __('catalog.products.photo_help') }}</p>
                            </div>
                        </div>
                        <div class="lr-logo-preview">
                            <span class="lr-logo-preview__img">
                                @if ($image && method_exists($image, 'temporaryUrl'))
                                    <img src="{{ $image->temporaryUrl() }}" alt="{{ __('catalog.fields.image') }}">
                                @elseif ($this->editingProduct?->imageUrl())
                                    <img src="{{ $this->editingProduct->imageUrl() }}" alt="{{ $this->editingProduct->translate('name') }}">
                                @else
                                    <i class="bi bi-image"></i>
                                @endif
                            </span>
                            <div class="flex-grow-1 min-w-0">
                                <input class="form-control" type="file" wire:model="image"
                                    accept="{{ implode(',', array_map(fn ($m) => '.'.$m, config('restaurant.uploads.logo_mimes', []))) }}">
                                @error('image') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                <div wire:loading wire:target="image" class="lr-loading mt-2">
                                    <span class="lr-spinner"></span> {{ __('common.loading') }}
                                </div>
                            </div>
                        </div>
                    </section>

                    <div class="lr-sticky-actions">
                        <span class="lr-text-small lr-text-muted"><i class="bi bi-shield-check"></i> {{ __('settings.audit_hint') }}</span>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-soft" wire:click="cancelEdit">{{ __('common.cancel') }}</button>
                            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">
                                <span wire:loading.remove>{{ __('common.save') }}</span>
                                <span wire:loading>{{ __('common.saving') }}</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </section>
    @endif

    <section class="lr-card">
        <div class="lr-card__body">
            <div class="row g-2 mb-4">
                <div class="col-12 col-md-5">
                    <label class="form-label" for="product-search">{{ __('common.search') }}</label>
                    <input id="product-search" type="search" wire:model.live.debounce.300ms="search"
                        placeholder="{{ __('catalog.products.search_placeholder') }}" class="form-control">
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label" for="product-filter-category">{{ __('catalog.fields.category') }}</label>
                    <select id="product-filter-category" wire:model.live="categoryFilter" class="form-select">
                        <option value="">{{ __('catalog.products.all_categories') }}</option>
                        @foreach ($this->categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-2">
                    <label class="form-label" for="product-filter-available">{{ __('common.status') }}</label>
                    <select id="product-filter-available" wire:model.live="availableFilter" class="form-select">
                        <option value="">{{ __('common.all') }}</option>
                        <option value="available">{{ __('catalog.products.available') }}</option>
                        <option value="unavailable">{{ __('catalog.products.unavailable') }}</option>
                    </select>
                </div>
                <div class="col-12 col-md-2 d-flex align-items-end">
                    <button type="button" class="btn btn-soft w-100" wire:click="clearFilters">
                        <i class="bi bi-arrow-counterclockwise"></i> {{ __('common.reset') }}
                    </button>
                </div>
            </div>

            @if ($this->products->isEmpty())
                <div class="lr-empty">
                    <span class="lr-empty__icon"><i class="bi bi-bag"></i></span>
                    <h3>{{ __('catalog.products.empty') }}</h3>
                    <p>{{ __('catalog.products.empty_hint') }}</p>
                </div>
            @else
                <div class="table-responsive lr-table-responsive">
                    <table class="table lr-table align-middle">
                        <thead>
                            <tr>
                                <th>{{ __('catalog.fields.name') }}</th>
                                <th>{{ __('catalog.fields.menu_code') }}</th>
                                <th>{{ __('catalog.fields.category') }}</th>
                                <th>{{ __('catalog.fields.price') }}</th>
                                <th>{{ __('common.status') }}</th>
                                <th class="text-end">{{ __('common.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->products as $product)
                                <tr wire:key="product-{{ $product->id }}">
                                    <td>
                                        <div class="lr-table__primary">
                                            <span class="lr-logo-preview__img" style="width:44px;height:44px;flex-basis:44px;border-radius:12px;font-size:.8rem;">
                                                @if ($product->imageUrl())
                                                    <img src="{{ $product->imageUrl() }}" alt="{{ $product->translate('name') }}">
                                                @else
                                                    <i class="bi bi-image"></i>
                                                @endif
                                            </span>
                                            <div class="min-w-0">
                                                <div class="fw-semibold text-break">{{ $product->translate('name') }}</div>
                                                <div class="lr-text-small lr-text-muted text-break">{{ \Illuminate\Support\Str::limit($product->translate('description'), 60) }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><x-menu-code :code="$product->menu_code" compact /></td>
                                    <td class="lr-text-small">{{ $product->category->translate('name') }}</td>
                                    <td class="fw-semibold">{{ $product->formattedPrice(null, app()->getLocale()) }}</td>
                                    <td>
                                        <button type="button"
                                            class="lr-badge {{ $product->is_available ? 'lr-badge--active' : 'lr-badge--inactive' }} border-0"
                                            wire:click="toggleStatus({{ $product->id }})">
                                            {{ $product->is_available ? __('catalog.products.available') : __('catalog.products.unavailable') }}
                                        </button>
                                    </td>
                                    <td>
                                        <div class="d-flex justify-content-end gap-2">
                                            <button type="button" class="btn btn-soft btn-sm" wire:click="edit({{ $product->id }})">
                                                <i class="bi bi-pencil"></i> {{ __('common.edit') }}
                                            </button>
                                            <button type="button" class="btn btn-outline-danger btn-sm"
                                                wire:click="delete({{ $product->id }})"
                                                wire:confirm="{{ __('catalog.products.delete_confirm', ['name' => $product->translate('name')]) }}">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">{{ $this->products->links() }}</div>
            @endif
        </div>
    </section>
</div>
