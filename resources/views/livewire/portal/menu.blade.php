<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\RestaurantProfile;
use App\Models\TableQrCode;
use function Livewire\Volt\{computed, layout, mount, state, with};

layout('layouts.portal');

with(fn (): array => ['restaurant' => RestaurantProfile::current()]);

state([
    'token' => fn () => (string) request()->route('token'),
    'qrId' => null,
    'category' => '',
    'search' => '',
    'optionsProductId' => null,
    'optionsQuantity' => 1,
    'optionsModifiers' => [],
    'optionsObservation' => '',
]);

mount(function (string $token) {
    $qr = app(\App\Services\CustomerPortalService::class)->resolve($token);
    abort_unless($qr, 404);
    $this->qrId = $qr->id;
});

$qr = computed(fn () => $this->qrId ? TableQrCode::query()->with('table')->find($this->qrId) : null);

$categories = computed(fn () => Category::query()
    ->with('translations')
    ->where('is_active', true)
    ->orderBy('sort_order')
    ->orderBy('name')
    ->get());

$products = computed(fn () => Product::query()
    ->with(['translations', 'category.translations', 'modifierGroups'])
    ->where('is_available', true)
    ->when($this->category !== '', fn ($query) => $query->where('category_id', $this->category))
    ->when($this->search !== '', fn ($query) => $query->where('name', 'like', '%'.$this->search.'%'))
    ->orderBy('sort_order')
    ->orderBy('name')
    ->get());

$customer = computed(function () {
    if (! $this->qr) {
        return null;
    }

    return app(\App\Services\CustomerPortalService::class)->touchCustomerSession($this->qr)['session'];
});

$cartCount = computed(fn () => $this->customer
    ? count(app(\App\Services\DigitalCartService::class)->get($this->customer))
    : 0);

$optionsProduct = computed(fn () => $this->optionsProductId
    ? Product::query()->with(['translations', 'modifierGroups.translations', 'modifierGroups.modifiers.translations'])->find($this->optionsProductId)
    : null);

$addDirect = function (int $productId): void {
    if (! $this->customer) {
        return;
    }

    app(\App\Services\DigitalCartService::class)->add($this->customer, $productId, 1);
    $this->dispatch('toast', message: __('portal.cart.added'), type: 'success');
};

$openOptions = function (int $productId): void {
    $this->optionsProductId = $productId;
    $this->optionsQuantity = 1;
    $this->optionsModifiers = [];
    $this->optionsObservation = '';
};

$closeOptions = function (): void {
    $this->optionsProductId = null;
};

$toggleOptionModifier = function (int $groupId, int $modifierId): void {
    $selected = $this->optionsModifiers[$groupId] ?? [];

    if (in_array($modifierId, $selected, true)) {
        $selected = array_values(array_filter($selected, fn ($id) => (int) $id !== $modifierId));
    } else {
        $selected[] = $modifierId;
    }

    $this->optionsModifiers[$groupId] = $selected;
};

$addOptions = function (): void {
    if (! $this->customer || ! $this->optionsProduct) {
        return;
    }

    app(\App\Services\DigitalCartService::class)->add(
        $this->customer,
        $this->optionsProduct->id,
        (int) $this->optionsQuantity,
        $this->optionsModifiers,
        $this->optionsObservation,
    );

    $this->dispatch('toast', message: __('portal.cart.added'), type: 'success');
    $this->closeOptions();
};

?>

<div class="lr-portal-page">
    @if (! $this->qr)
        <section class="lr-portal-invalid">
            <span class="lr-portal-invalid__icon"><i class="bi bi-qr-code"></i></span>
            <h1>{{ __('portal.invalid_qr.title') }}</h1>
            <p>{{ __('portal.invalid_qr.message') }}</p>
        </section>
    @else
        <header class="lr-portal-top">
            <a href="{{ route('portal.table', $this->qr->token) }}" class="lr-portal-back" aria-label="{{ __('portal.menu.back') }}">
                <i class="bi bi-arrow-left"></i>
            </a>
            <div class="lr-portal-top__brand">
                @if ($restaurant->logoUrl())
                    <img src="{{ $restaurant->logoUrl() }}" alt="{{ $restaurant->commercial_name }}">
                @else
                    <span class="lr-portal-top__initials">{{ $restaurant->initials() }}</span>
                @endif
                <span>{{ $restaurant->commercial_name }}</span>
            </div>
            <div class="lr-portal-langs" aria-label="{{ __('portal.language') }}">
                @foreach (config('restaurant.locales') as $code => $locale)
                    <a href="{{ route('locale.update', $code) }}"
                        class="{{ app()->getLocale() === $code ? 'is-active' : '' }}">{{ $locale['short'] }}</a>
                @endforeach
            </div>
        </header>

        <section class="lr-portal-menu-head">
            <span class="lr-portal-hero__table">
                <i class="bi bi-grid-3x3"></i> {{ __('portal.table') }} {{ $this->qr->table?->name }}
            </span>
            <h1>{{ __('portal.menu.title') }}</h1>
            <p>{{ __('portal.menu.subtitle') }}</p>
            <div class="lr-portal-search">
                <i class="bi bi-search"></i>
                <input type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('portal.menu.search') }}"
                    aria-label="{{ __('portal.menu.search') }}">
            </div>
            @if ($restaurant->menuPdfExists())
                <a href="{{ $restaurant->menuPdfUrl() }}" target="_blank" rel="noopener noreferrer" class="lr-portal-pdf-link">
                    <i class="bi bi-file-earmark-pdf"></i> {{ __('portal.welcome.view_pdf') }}
                    <i class="bi bi-box-arrow-up-right"></i>
                </a>
            @endif
        </section>

        <nav class="lr-portal-chips" aria-label="{{ __('catalog.categories.title') }}">
            <button type="button" class="{{ $category === '' ? 'is-active' : '' }}" wire:click="$set('category', '')">
                {{ __('portal.menu.all') }}
            </button>
            @foreach ($this->categories as $item)
                <button type="button" class="{{ (string) $category === (string) $item->id ? 'is-active' : '' }}"
                    wire:click="$set('category', '{{ $item->id }}')">
                    {{ $item->translate('name', app()->getLocale()) }}
                </button>
            @endforeach
        </nav>

        @if ($this->products->isEmpty())
            <div class="lr-portal-empty">
                <i class="bi bi-bag"></i>
                <p>{{ __('portal.menu.empty') }}</p>
            </div>
        @else
            <section class="lr-portal-products">
                @foreach ($this->products as $product)
                    <button type="button" class="lr-portal-product"
                        wire:key="portal-product-{{ $product->id }}"
                        wire:click="{{ $product->modifierGroups->isNotEmpty() ? 'openOptions('.$product->id.')' : 'addDirect('.$product->id.')' }}"
                        @if ($product->modifierGroups->isEmpty())
                            data-quick-add="{{ __('portal.cart.added') }}"
                        @endif>
                        <div class="lr-portal-product__image">
                            <x-menu-code :code="$product->menu_code" />
                            @if ($product->imageUrl())
                                <img src="{{ $product->imageUrl() }}" alt="{{ $product->translate('name', app()->getLocale()) }}" loading="lazy">
                            @else
                                <i class="bi bi-image"></i>
                            @endif
                        </div>
                        <div class="lr-portal-product__body">
                            <span class="lr-portal-product__category">{{ $product->category?->translate('name', app()->getLocale()) }}</span>
                            <h2>{{ $product->translate('name', app()->getLocale()) }}</h2>
                            @if ($product->translate('description', app()->getLocale()))
                                <p>{{ \Illuminate\Support\Str::limit($product->translate('description', app()->getLocale()), 90) }}</p>
                            @endif
                            @if ($product->modifierGroups->isNotEmpty())
                                <span class="lr-portal-product__extras">
                                    <i class="bi bi-plus-square"></i> {{ __('portal.menu.modifiers') }}
                                </span>
                            @endif
                            <div class="lr-portal-product__footer">
                                <strong>{{ $product->formattedPrice(null, app()->getLocale()) }}</strong>
                            </div>
                        </div>
                    </button>
                @endforeach
            </section>
        @endif

        @if ($this->optionsProduct)
            <div class="lr-portal-sheet" wire:key="portal-options">
                <div class="lr-portal-sheet__head">
                    <strong>{{ $this->optionsProduct->translate('name', app()->getLocale()) }}</strong>
                    <button type="button" wire:click="closeOptions" aria-label="{{ __('common.close') }}">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>
                @foreach ($this->optionsProduct->modifierGroups as $group)
                    <p class="lr-portal-sheet__label">
                        {{ $group->translate('name', app()->getLocale()) }}
                        @if ($group->is_required) <span class="text-danger">*</span> @endif
                    </p>
                    <div class="lr-portal-sheet__options">
                        @foreach ($group->modifiers->where('is_available', true) as $modifier)
                            @php $selected = in_array($modifier->id, $optionsModifiers[$group->id] ?? [], true); @endphp
                            <button type="button" class="{{ $selected ? 'is-active' : '' }}"
                                wire:click="toggleOptionModifier({{ $group->id }}, {{ $modifier->id }})">
                                <i class="bi {{ $selected ? 'bi-check2-circle' : 'bi-circle' }}"></i>
                                {{ $modifier->translate('name', app()->getLocale()) }}
                            </button>
                        @endforeach
                    </div>
                @endforeach
                <div class="lr-portal-sheet__row">
                    <span>{{ __('pos.quantity') }}</span>
                    <div class="lr-portal-stepper">
                        <button type="button" wire:click="$set('optionsQuantity', {{ max(1, (int) $optionsQuantity - 1) }})">−</button>
                        <strong>{{ $optionsQuantity }}</strong>
                        <button type="button" wire:click="$set('optionsQuantity', {{ (int) $optionsQuantity + 1 }})">+</button>
                    </div>
                </div>
                <textarea class="form-control" wire:model="optionsObservation" rows="2"
                    placeholder="{{ __('pos.observation_placeholder') }}"></textarea>
                <button type="button" class="lr-portal-primary" wire:click="addOptions">
                    <i class="bi bi-plus-lg"></i> {{ __('portal.cart.add') }}
                </button>
            </div>
        @endif

        <a href="{{ route('portal.cart', $this->qr->token) }}" class="lr-portal-cart-bar">
            <i class="bi bi-cart3"></i>
            <span>{{ __('portal.menu.cart') }}</span>
            <b>{{ $this->cartCount }}</b>
            <i class="bi bi-arrow-right"></i>
        </a>
    @endif
</div>
