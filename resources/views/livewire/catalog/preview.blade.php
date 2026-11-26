<?php

use App\Models\Category;
use App\Models\Product;
use function Livewire\Volt\{layout, state, with};

layout('layouts.admin');

state([
    'category' => '',
]);

with(fn (): array => [
    'categories' => Category::query()
        ->with('translations')
        ->orderBy('sort_order')
        ->orderBy('name')
        ->get(),
    'products' => Product::query()
        ->with(['category', 'translations', 'modifierGroups'])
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
    </div>

    <div class="lr-alert lr-alert--info mb-4" role="note">
        <i class="bi bi-info-circle-fill mt-1"></i>
        <span>{{ __('catalog.preview.notice') }}</span>
    </div>

    <div class="lr-category-chips mb-4">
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

    @if ($products->isEmpty())
        <div class="lr-empty">
            <span class="lr-empty__icon"><i class="bi bi-bag"></i></span>
            <h3>{{ __('catalog.preview.no_products') }}</h3>
            <p>{{ __('catalog.products.empty_hint') }}</p>
        </div>
    @else
        <div class="lr-product-grid">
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
                        <h3>{{ $product->translate('name') }}</h3>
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
