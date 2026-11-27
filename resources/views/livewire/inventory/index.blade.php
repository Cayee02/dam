<?php

use App\Enums\StockDirection;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\InventoryService;
use App\Support\Quantity;
use function Livewire\Volt\{computed, layout, state, usesPagination};

layout('layouts.admin');

usesPagination();

state([
    'productId' => '',
    'direction' => 'in',
    'quantity' => '',
    'reason' => '',
    'status' => '',
    'statusType' => 'success',
]);

$products = computed(fn () => Product::query()
    ->where('track_inventory', true)
    ->orderBy('name')
    ->get(['id', 'name', 'stock_quantity', 'unit']));

$movements = computed(fn () => StockMovement::query()
    ->with(['product', 'creator'])
    ->latest('created_at')
    ->paginate(15));

$adjust = function (InventoryService $service): void {
    $this->validate([
        'productId' => ['required', 'exists:products,id'],
        'direction' => ['required', 'in:in,out'],
        'quantity' => ['required', 'numeric', 'min:0.0001'],
        'reason' => ['required', 'string', 'max:120'],
    ]);

    try {
        $service->adjust(
            Product::query()->findOrFail($this->productId),
            StockDirection::from($this->direction),
            $this->quantity,
            $this->reason,
            auth()->user(),
        );

        $this->statusType = 'success';
        $this->status = __('inventory.saved');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
        $this->reset(['quantity', 'reason']);
    } catch (\RuntimeException $exception) {
        $this->statusType = 'danger';
        $this->status = $exception->getMessage();
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    }
};

?>

<div>
    <div class="lr-page-header">
        <div>
            <span class="lr-eyebrow">{{ __('navigation.administration') }}</span>
            <h2>{{ __('inventory.title') }}</h2>
            <p>{{ __('inventory.subtitle') }}</p>
        </div>
    </div>


    <p class="lr-alert lr-alert--info" role="note">
        <i class="bi bi-info-circle-fill"></i> {{ __('inventory.enabled_hint') }} {{ __('inventory.negative_allowed') }}
    </p>

    <section class="lr-card mb-4">
        <div class="lr-card__header">
            <div>
                <h3>{{ __('inventory.adjust_title') }}</h3>
                <p>{{ __('inventory.movements') }}</p>
            </div>
        </div>
        <div class="lr-card__body">
            <form wire:submit="adjust">
                <div class="lr-form-grid">
                    <div>
                        <label class="form-label" for="inventory-product">{{ __('inventory.fields.product') }}</label>
                        <select id="inventory-product" wire:model="productId" class="form-select @error('productId') is-invalid @enderror">
                            <option value="">—</option>
                            @foreach ($this->products as $product)
                                <option value="{{ $product->id }}">
                                    {{ $product->name }} · {{ Quantity::format($product->stock_quantity) }} {{ $product->unit }}
                                </option>
                            @endforeach
                        </select>
                        @error('productId') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label class="form-label" for="inventory-direction">{{ __('inventory.fields.movement') }}</label>
                        <select id="inventory-direction" wire:model="direction" class="form-select">
                            <option value="in">{{ __('inventory.add_stock') }}</option>
                            <option value="out">{{ __('inventory.remove_stock') }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label" for="inventory-quantity">{{ __('inventory.fields.quantity') }}</label>
                        <input id="inventory-quantity" type="text" inputmode="decimal" wire:model="quantity"
                            class="form-control @error('quantity') is-invalid @enderror">
                        @error('quantity') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label class="form-label" for="inventory-reason">{{ __('inventory.fields.reason') }}</label>
                        <input id="inventory-reason" type="text" wire:model="reason" maxlength="120"
                            class="form-control @error('reason') is-invalid @enderror">
                        @error('reason') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
                <div class="d-flex justify-content-end mt-3">
                    <button type="submit" class="btn btn-primary btn-lg">{{ __('inventory.adjust') }}</button>
                </div>
            </form>
        </div>
    </section>

    <section class="lr-card">
        <div class="lr-card__header">
            <h3>{{ __('inventory.movements') }}</h3>
        </div>
        <div class="lr-card__body">
            @if ($this->movements->isEmpty())
                <div class="lr-empty">
                    <span class="lr-empty__icon"><i class="bi bi-box-seam"></i></span>
                    <p>{{ __('inventory.empty') }}</p>
                </div>
            @else
                <div class="table-responsive lr-table-responsive">
                    <table class="table lr-table align-middle">
                        <thead>
                            <tr>
                                <th>{{ __('inventory.fields.product') }}</th>
                                <th>{{ __('inventory.fields.movement') }}</th>
                                <th>{{ __('inventory.fields.quantity') }}</th>
                                <th>{{ __('inventory.current_stock') }}</th>
                                <th>{{ __('inventory.fields.reason') }}</th>
                                <th>{{ __('inventory.fields.date') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->movements as $movement)
                                <tr wire:key="movement-{{ $movement->id }}">
                                    <td class="fw-semibold">{{ $movement->product->name }}</td>
                                    <td>
                                        <span class="lr-badge {{ $movement->direction === \App\Enums\StockDirection::In ? 'lr-badge--active' : 'lr-badge--manager' }}">
                                            <i class="bi {{ $movement->direction->icon() }}"></i>
                                            {{ $movement->direction->label() }}
                                        </span>
                                    </td>
                                    <td>{{ Quantity::format($movement->quantity) }}</td>
                                    <td>{{ $movement->stock_after }}</td>
                                    <td class="lr-text-small">{{ $movement->reason }}</td>
                                    <td class="lr-text-small">{{ $movement->created_at->translatedFormat('d/m H:i') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">{{ $this->movements->links() }}</div>
            @endif
        </div>
    </section>
</div>
