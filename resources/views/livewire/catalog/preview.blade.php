<?php

use App\Models\Category;
use App\Models\Product;
use function Livewire\Volt\{layout, state, with};

layout('layouts.admin');

state([
    'category' => '',
    'columns' => 4,
]);

$setColumns = function (int $columns): void {
    $this->columns = in_array($columns, [4, 5, 6, 8], true) ? $columns : 4;
};

with(fn (): array => [
    'categories' => Category::query()
        ->with('translations')
        ->orderBy('sort_order')
        ->orderBy('name')
        ->get(),
    'products' => Product::query()
        ->with(['category.translations', 'translations', 'modifierGroups'])
        ->where('is_available', true)
        ->when($this->category !== '', fn ($query) => $query->where('category_id', $this->category))
        ->orderBy('sort_order')
        ->orderBy('name')
        ->get(),
]);

?>

<div>
    <div class="lr-page-header">
        <div>
            <span class="lr-eyebrow">{{ __('navigation.catalog') }}</span>
            <h2>{{ __('catalog.preview.title') }}</h2>
            <p>{{ __('catalog.preview.subtitle') }}</p>
        </div>
        <span class="lr-badge lr-badge--active">
            <i class="bi bi-eye"></i> {{ __('catalog.preview.read_only') }} · {{ $products->count() }}
        </span>
    </div>

    <section class="lr-preview-toolbar">
        <div class="lr-category-chips">
            <button type="button" class="lr-chip {{ $category === '' ? 'is-active' : '' }}" wire:click="$set('category', '')">
                {{ __('catalog.preview.all') }}
            </button>
            @foreach ($categories as $item)
                <button type="button" class="lr-chip {{ (string) $category === (string) $item->id ? 'is-active' : '' }}"
                    wire:click="$set('category', '{{ $item->id }}')">
                    {{ $item->translate('name') }}
                </button>
            @endforeach
        </div>

        <div class="lr-preview-columns" aria-label="{{ __('catalog.preview.columns') }}">
            <span>{{ __('catalog.preview.columns') }}</span>
            @foreach ([4, 5, 6, 8] as $cols)
                <button type="button" class="lr-preview-col {{ $columns === $cols ? 'is-active' : '' }}"
                    wire:click="setColumns({{ $cols }})" aria-pressed="{{ $columns === $cols ? 'true' : 'false' }}">
                    {{ $cols }}
                </button>
            @endforeach
        </div>
    </section>

    @if ($products->isEmpty())
        <div class="lr-empty">
            <span class="lr-empty__icon"><i class="bi bi-bag"></i></span>
            <h3>{{ __('catalog.preview.no_products') }}</h3>
            <p>{{ __('catalog.products.empty_hint') }}</p>
        </div>
    @else
        <div class="lr-preview-grid" style="--lr-preview-cols: {{ $columns }}">
            @foreach ($products as $product)
                <article class="lr-product-card" wire:key="preview-{{ $product->id }}">
                    <div class="lr-product-card__image">
                        @if ($product->imageUrl())
                            <img src="{{ $product->imageUrl() }}" alt="{{ $product->translate('name') }}" loading="lazy">
                        @else
                            <span><i class="bi bi-image"></i> {{ __('catalog.preview.no_image') }}</span>
                        @endif
                    </div>
                    <div class="lr-product-card__body">
                        <div class="lr-product-card__category">{{ $product->category->translate('name') }}</div>
                        <h3><x-menu-code :code="$product->menu_code" compact /> {{ $product->translate('name') }}</h3>
                        @if ($product->translate('description'))
                            <p>{{ \Illuminate\Support\Str::limit($product->translate('description'), 80) }}</p>
                        @endif
                        <div class="lr-product-card__footer">
                            <span class="lr-product-card__price">{{ $product->formattedPrice(null, app()->getLocale()) }}</span>
                            @if ($product->modifierGroups->isNotEmpty())
                                <span class="lr-badge"><i class="bi bi-plus-square"></i> {{ $product->modifierGroups->count() }}</span>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>
