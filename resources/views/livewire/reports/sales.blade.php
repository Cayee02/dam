<?php

use App\Enums\Currency;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\RestaurantProfile;
use App\Models\User;
use App\Services\CurrencyService;
use App\Services\ReportService;
use App\Support\Money;
use App\Support\Quantity;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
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

$itemsSold = computed(function (): string {
    $total = BigDecimal::zero();

    foreach ($this->data['products'] as $row) {
        $total = $total->plus($row['quantity']);
    }

    return Quantity::format($total->toScale(4, RoundingMode::HalfUp)->__toString());
});

$productRows = computed(function (): array {
    $rows = $this->data['products'];
    $max = BigDecimal::zero();

    foreach ($rows as $row) {
        $value = BigDecimal::of($row['total']);

        if ($value->compareTo($max) > 0) {
            $max = $value;
        }
    }

    return array_map(static fn (array $row): array => [
        ...$row,
        'quantity_label' => Quantity::format($row['quantity']),
        'total_label' => Money::format($row['total']),
        'percent' => $max->isZero()
            ? '0'
            : BigDecimal::of($row['total'])->multipliedBy('100')->dividedBy($max, 2, RoundingMode::HalfUp)->__toString(),
    ], $rows);
});

$methodRows = computed(function (): array {
    $rows = $this->data['methods'];
    $max = BigDecimal::zero();

    foreach ($rows as $row) {
        $value = BigDecimal::of($row['total']);

        if ($value->compareTo($max) > 0) {
            $max = $value;
        }
    }

    return array_map(static fn (array $row): array => [
        ...$row,
        'total_label' => Money::format($row['total']),
        'percent' => $max->isZero()
            ? '0'
            : BigDecimal::of($row['total'])->multipliedBy('100')->dividedBy($max, 2, RoundingMode::HalfUp)->__toString(),
    ], $rows);
});

$equivalents = computed(function (): array {
    $base = RestaurantProfile::current()->base_currency;
    $service = app(CurrencyService::class);
    $rows = [];

    foreach (Currency::cases() as $currency) {
        try {
            $value = $currency->format(
                $service->convert($this->data['net'], $base, $currency),
                app()->getLocale(),
            );
        } catch (\RuntimeException $exception) {
            $value = '—';
        }

        $rows[] = ['currency' => $currency, 'value' => $value];
    }

    return $rows;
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
        <span class="lr-badge lr-badge--active">
            {{ __('reports.sales.period') }}: {{ \Carbon\Carbon::parse($from)->translatedFormat('d M') }} – {{ \Carbon\Carbon::parse($to)->translatedFormat('d M Y') }}
        </span>
        <div class="lr-inline">
            <div class="btn-group" role="group" aria-label="{{ __('reports.actions.export') }}">
                <a class="btn btn-soft btn-lg" href="{{ route('reports.sales.export.xlsx', ['from' => $from, 'to' => $to, 'product_id' => $product_id, 'payment_method_id' => $payment_method_id, 'user_id' => $user_id]) }}">
                    <i class="bi bi-file-earmark-excel"></i> XLSX
                </a>
                <a class="btn btn-soft btn-lg" href="{{ route('reports.sales.export.pdf', ['from' => $from, 'to' => $to, 'product_id' => $product_id, 'payment_method_id' => $payment_method_id, 'user_id' => $user_id]) }}">
                    <i class="bi bi-file-earmark-pdf"></i> PDF
                </a>
            </div>
            <button type="button" class="btn btn-soft btn-lg" onclick="window.print()">
                <i class="bi bi-printer"></i> {{ __('reports.actions.print') }}
            </button>
        </div>
    </div>

    <section class="lr-card lr-report-filters mb-4">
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
                        @foreach (PaymentMethod::query()->with('translations')->orderBy('sort_order')->get() as $method)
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

    <section class="lr-report-kpis">
        <div class="lr-report-kpi">
            <span class="lr-report-kpi__icon"><i class="bi bi-cash-stack"></i></span>
            <div>
                <small>{{ __('reports.daily.gross') }}</small>
                <strong>{{ Money::format($this->data['gross']) }}</strong>
            </div>
        </div>
        <div class="lr-report-kpi">
            <span class="lr-report-kpi__icon is-secondary"><i class="bi bi-arrow-repeat"></i></span>
            <div>
                <small>{{ __('reports.daily.refunds') }}</small>
                <strong>{{ Money::format($this->data['refunded']) }}</strong>
            </div>
        </div>
        <div class="lr-report-kpi is-highlight">
            <span class="lr-report-kpi__icon is-accent"><i class="bi bi-check2-circle"></i></span>
            <div>
                <small>{{ __('reports.daily.net') }}</small>
                <strong>{{ Money::format($this->data['net']) }}</strong>
            </div>
        </div>
        <div class="lr-report-kpi">
            <span class="lr-report-kpi__icon is-info"><i class="bi bi-bag-check"></i></span>
            <div>
                <small>{{ __('reports.sales.items_sold') }}</small>
                <strong>{{ $this->itemsSold }}</strong>
            </div>
        </div>
    </section>

    <section class="lr-report-equivalents">
        <span><i class="bi bi-currency-exchange"></i> {{ __('reports.sales.equivalents') }}</span>
        @foreach ($this->equivalents as $equivalent)
            <span class="lr-report-equivalents__item">
                <b>{{ $equivalent['currency']->value }}</b> {{ $equivalent['value'] }}
            </span>
        @endforeach
    </section>

    <div class="lr-report-insights">
        <section class="lr-card">
            <div class="lr-card__header">
                <h3><i class="bi bi-trophy"></i> {{ __('reports.sales.top_products') }}</h3>
                <span class="lr-badge">{{ count($this->data['products']) }}</span>
            </div>
            <div class="lr-card__body">
                @if ($this->productRows === [])
                    <p class="lr-text-muted mb-0">{{ __('reports.empty') }}</p>
                @else
                    <div class="lr-report-bars">
                        @foreach ($this->productRows as $row)
                            <div class="lr-report-bar">
                                <div class="lr-report-bar__head">
                                    <span>{{ $row['name'] }}</span>
                                    <b>{{ $row['total_label'] }}</b>
                                </div>
                                <div class="lr-report-bar__track"><i style="width: {{ $row['percent'] }}%"></i></div>
                                <div class="lr-report-bar__meta">
                                    <span>{{ $row['quantity_label'] }} {{ __('reports.sales.quantity') }}</span>
                                    <span>{{ $row['percent'] }}%</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        <div class="lr-report-side">
            <section class="lr-card">
                <div class="lr-card__header">
                    <h3><i class="bi bi-credit-card"></i> {{ __('reports.sales.methods') }}</h3>
                </div>
                <div class="lr-card__body">
                    @if ($this->methodRows === [])
                        <p class="lr-text-muted mb-0">{{ __('reports.empty') }}</p>
                    @else
                        <div class="lr-report-methods">
                            @foreach ($this->methodRows as $row)
                                <div class="lr-report-method">
                                    <div class="lr-report-method__top">
                                        <span>{{ $row['name'] }}</span>
                                        <b>{{ $row['total_label'] }}</b>
                                    </div>
                                    <div class="lr-report-bar__track"><i style="width: {{ $row['percent'] }}%"></i></div>
                                    <small>{{ $row['count'] }} · {{ $row['percent'] }}%</small>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>

            <section class="lr-card">
                <div class="lr-card__header">
                    <h3><i class="bi bi-people"></i> {{ __('reports.sales.users') }}</h3>
                </div>
                <div class="lr-card__body">
                    @if ($this->data['users'] === [])
                        <p class="lr-text-muted mb-0">{{ __('reports.empty') }}</p>
                    @else
                        <div class="lr-report-users">
                            @foreach ($this->data['users'] as $row)
                                <div class="lr-report-user">
                                    <span>{{ \Illuminate\Support\Str::initials($row['name']) }}</span>
                                    <strong>{{ $row['name'] }}</strong>
                                    <b>{{ Money::format($row['total']) }}</b>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>
        </div>
    </div>
</div>
