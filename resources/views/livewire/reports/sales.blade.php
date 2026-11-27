<?php

use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\User;
use App\Services\ReportService;
use App\Support\Money;
use App\Support\Quantity;
use function Livewire\Volt\{computed, layout, state};

layout('layouts.admin');

state([
    'from' => fn () => now()->startOfMonth()->toDateString(),
    'to' => fn () => now()->toDateString(),
    'product_id' => '',
    'payment_method_id' => '',
    'user_id' => '',
]);

$data = computed(function () {
    return app(ReportService::class)->sales([
        'from' => $this->from,
        'to' => $this->to,
        'product_id' => $this->product_id,
        'payment_method_id' => $this->payment_method_id,
        'user_id' => $this->user_id,
    ]);
});

$clearFilters = function (): void {
    $this->from = now()->startOfMonth()->toDateString();
    $this->to = now()->toDateString();
    $this->product_id = '';
    $this->payment_method_id = '';
    $this->user_id = '';
};

?>

<div>
    <div class="lr-page-header">
        <div>
            <span class="lr-eyebrow">{{ __('navigation.reports') }}</span>
            <h2>{{ __('reports.sales.title') }}</h2>
            <p>{{ __('reports.sales.subtitle') }}</p>
        </div>
        <div class="lr-inline">
            <a class="btn btn-soft btn-lg" href="{{ route('reports.sales.export', ['from' => $from, 'to' => $to, 'product_id' => $product_id, 'payment_method_id' => $payment_method_id, 'user_id' => $user_id]) }}">
                <i class="bi bi-download"></i> {{ __('reports.actions.export_csv') }}
            </a>
            <button type="button" class="btn btn-soft btn-lg" onclick="window.print()">
                <i class="bi bi-printer"></i> {{ __('reports.actions.print') }}
            </button>
        </div>
    </div>

    <section class="lr-card mb-4">
        <div class="lr-card__body">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-3">
                    <label class="form-label" for="sales-from">{{ __('reports.filters.from') }}</label>
                    <input id="sales-from" type="date" wire:model.live="from" class="form-control">
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label" for="sales-to">{{ __('reports.filters.to') }}</label>
                    <input id="sales-to" type="date" wire:model.live="to" class="form-control">
                </div>
                <div class="col-12 col-md-2">
                    <label class="form-label" for="sales-product">{{ __('reports.filters.product') }}</label>
                    <select id="sales-product" wire:model.live="product_id" class="form-select">
                        <option value="">{{ __('reports.filters.all') }}</option>
                        @foreach (Product::query()->orderBy('name')->get(['id', 'name']) as $product)
                            <option value="{{ $product->id }}">{{ $product->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-2">
                    <label class="form-label" for="sales-method">{{ __('reports.filters.method') }}</label>
                    <select id="sales-method" wire:model.live="payment_method_id" class="form-select">
                        <option value="">{{ __('reports.filters.all') }}</option>
                        @foreach (PaymentMethod::query()->orderBy('sort_order')->get() as $method)
                            <option value="{{ $method->id }}">{{ $method->translate('name', app()->getLocale()) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-2">
                    <label class="form-label" for="sales-user">{{ __('reports.filters.user') }}</label>
                    <select id="sales-user" wire:model.live="user_id" class="form-select">
                        <option value="">{{ __('reports.filters.all') }}</option>
                        @foreach (User::query()->orderBy('name')->get(['id', 'name']) as $user)
                            <option value="{{ $user->id }}">{{ $user->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="d-flex justify-content-end mt-3">
                <button type="button" class="btn btn-soft" wire:click="clearFilters">
                    <i class="bi bi-arrow-counterclockwise"></i> {{ __('reports.filters.clear') }}
                </button>
            </div>
        </div>
    </section>

    <section class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="lr-stat">
                <span class="lr-stat__icon"><i class="bi bi-cash-stack"></i></span>
                <div>
                    <p class="lr-stat__label">{{ __('reports.daily.gross') }}</p>
                    <p class="lr-stat__value">{{ Money::format($this->data['gross']) }}</p>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="lr-stat">
                <span class="lr-stat__icon is-secondary"><i class="bi bi-arrow-repeat"></i></span>
                <div>
                    <p class="lr-stat__label">{{ __('reports.daily.refunds') }}</p>
                    <p class="lr-stat__value">{{ Money::format($this->data['refunded']) }}</p>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="lr-stat">
                <span class="lr-stat__icon is-accent"><i class="bi bi-check2-circle"></i></span>
                <div>
                    <p class="lr-stat__label">{{ __('reports.daily.net') }}</p>
                    <p class="lr-stat__value">{{ Money::format($this->data['net']) }}</p>
                </div>
            </div>
        </div>
    </section>

    <div class="row g-4">
        <div class="col-12 col-xl-5">
            <section class="lr-card h-100">
                <div class="lr-card__header"><h3>{{ __('reports.sales.products') }}</h3></div>
                <div class="lr-card__body">
                    @if ($this->data['products'] === [])
                        <p class="lr-text-muted mb-0">{{ __('reports.empty') }}</p>
                    @else
                        <div class="table-responsive lr-table-responsive">
                            <table class="table lr-table align-middle">
                                <thead><tr><th>{{ __('reports.fields.product') }}</th><th>{{ __('reports.sales.quantity') }}</th><th>{{ __('reports.fields.amount') }}</th></tr></thead>
                                <tbody>
                                    @foreach ($this->data['products'] as $row)
                                        <tr><td class="fw-semibold">{{ $row['name'] }}</td><td>{{ Quantity::format($row['quantity']) }}</td><td>{{ Money::format($row['total']) }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </section>
        </div>
        <div class="col-12 col-xl-4">
            <section class="lr-card h-100">
                <div class="lr-card__header"><h3>{{ __('reports.sales.methods') }}</h3></div>
                <div class="lr-card__body">
                    @if ($this->data['methods'] === [])
                        <p class="lr-text-muted mb-0">{{ __('reports.empty') }}</p>
                    @else
                        <div class="table-responsive lr-table-responsive">
                            <table class="table lr-table align-middle">
                                <thead><tr><th>{{ __('reports.fields.method') }}</th><th>{{ __('reports.fields.count') }}</th><th>{{ __('reports.fields.amount') }}</th></tr></thead>
                                <tbody>
                                    @foreach ($this->data['methods'] as $row)
                                        <tr><td class="fw-semibold">{{ $row['name'] }}</td><td>{{ $row['count'] }}</td><td>{{ Money::format($row['total']) }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </section>
        </div>
        <div class="col-12 col-xl-3">
            <section class="lr-card h-100">
                <div class="lr-card__header"><h3>{{ __('reports.sales.users') }}</h3></div>
                <div class="lr-card__body">
                    @if ($this->data['users'] === [])
                        <p class="lr-text-muted mb-0">{{ __('reports.empty') }}</p>
                    @else
                        <div class="table-responsive lr-table-responsive">
                            <table class="table lr-table align-middle">
                                <thead><tr><th>{{ __('reports.fields.user') }}</th><th>{{ __('reports.fields.amount') }}</th></tr></thead>
                                <tbody>
                                    @foreach ($this->data['users'] as $row)
                                        <tr><td class="fw-semibold">{{ $row['name'] }}</td><td>{{ Money::format($row['total']) }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </section>
        </div>
    </div>
</div>
