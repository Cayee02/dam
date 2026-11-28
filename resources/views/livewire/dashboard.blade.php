<?php

use App\Models\DiningTable;
use App\Models\KitchenTicket;
use App\Models\Product;
use App\Models\TableSession;
use function Livewire\Volt\{layout, with};

layout('layouts.admin');

with(fn (): array => [
    'activeTables' => DiningTable::query()->where('is_active', true)->count(),
    'activeSessions' => TableSession::query()->whereIn('status', ['open', 'bill_requested'])->count(),
    'pendingTickets' => KitchenTicket::query()->whereIn('status', ['pending', 'preparing'])->count(),
    'availableProducts' => Product::query()->where('is_available', true)->count(),
]);

?>

<div class="d-grid gap-4">
    <section class="lr-hero">
        <span class="lr-eyebrow text-white-50">{{ __('navigation.dashboard') }}</span>
        <h2>{{ __('dashboard.hero.title') }}</h2>
        <p>{{ __('dashboard.hero.subtitle') }}</p>

        <div class="lr-hero__actions">
            <span class="lr-badge lr-badge--active">
                <i class="bi bi-person-circle"></i> {{ auth()->user()->name }} · {{ auth()->user()->role->label() }}
            </span>
            <span class="lr-badge lr-badge--waiter">
                <i class="bi bi-wifi"></i> {{ __('dashboard.system.online') }}
            </span>
        </div>
    </section>

    <section class="row g-3">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="lr-stat">
                <span class="lr-stat__icon"><i class="bi bi-grid-3x3"></i></span>
                <div>
                    <p class="lr-stat__label">{{ __('dashboard.stats.tables') }}</p>
                    <p class="lr-stat__value">{{ $activeTables }}</p>
                    <p class="lr-stat__hint">{{ __('dashboard.stats.tables_hint') }}</p>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="lr-stat">
                <span class="lr-stat__icon is-secondary"><i class="bi bi-people"></i></span>
                <div>
                    <p class="lr-stat__label">{{ __('dashboard.stats.sessions') }}</p>
                    <p class="lr-stat__value">{{ $activeSessions }}</p>
                    <p class="lr-stat__hint">{{ __('dashboard.stats.sessions_hint') }}</p>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="lr-stat">
                <span class="lr-stat__icon is-accent"><i class="bi bi-hourglass-split"></i></span>
                <div>
                    <p class="lr-stat__label">{{ __('dashboard.stats.pending_tickets') }}</p>
                    <p class="lr-stat__value">{{ $pendingTickets }}</p>
                    <p class="lr-stat__hint">{{ __('dashboard.stats.pending_tickets_hint') }}</p>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="lr-stat">
                <span class="lr-stat__icon is-info"><i class="bi bi-bag"></i></span>
                <div>
                    <p class="lr-stat__label">{{ __('dashboard.stats.products') }}</p>
                    <p class="lr-stat__value">{{ $availableProducts }}</p>
                    <p class="lr-stat__hint">{{ __('dashboard.stats.products_hint') }}</p>
                </div>
            </div>
        </div>
    </section>

    <section class="lr-card">
        <div class="lr-card__header">
            <div>
                <h3>{{ __('dashboard.quick_title') }}</h3>
                <p>{{ __('dashboard.quick_subtitle') }}</p>
            </div>
        </div>
        <div class="lr-card__body">
            <div class="lr-quick-grid">
                @can('operate-pos')
                    <a class="lr-quick-card" href="{{ route('pos.tables') }}">
                        <i class="bi bi-grid-3x3"></i>
                        <strong>{{ __('dashboard.quick.pos.title') }}</strong>
                        <span>{{ __('dashboard.quick.pos.hint') }}</span>
                    </a>
                @endcan

                @can('view-kitchen')
                    <a class="lr-quick-card" href="{{ route('kitchen.board') }}">
                        <i class="bi bi-fire"></i>
                        <strong>{{ __('dashboard.quick.kitchen.title') }}</strong>
                        <span>{{ __('dashboard.quick.kitchen.hint') }}</span>
                    </a>
                @endcan

                @can('charge')
                    <a class="lr-quick-card" href="{{ route('cash.index') }}">
                        <i class="bi bi-cash-coin"></i>
                        <strong>{{ __('dashboard.quick.cash.title') }}</strong>
                        <span>{{ __('dashboard.quick.cash.hint') }}</span>
                    </a>
                @endcan

                @can('manage-catalog')
                    <a class="lr-quick-card" href="{{ route('catalog.products.index') }}">
                        <i class="bi bi-bag"></i>
                        <strong>{{ __('dashboard.quick.catalog.title') }}</strong>
                        <span>{{ __('dashboard.quick.catalog.hint') }}</span>
                    </a>
                @endcan

                <a class="lr-quick-card" href="{{ route('catalog.preview') }}">
                    <i class="bi bi-grid-1x2-fill"></i>
                    <strong>{{ __('dashboard.quick.preview.title') }}</strong>
                    <span>{{ __('dashboard.quick.preview.hint') }}</span>
                </a>

                @can('manage-dining')
                    <a class="lr-quick-card" href="{{ route('dining.tables.index') }}">
                        <i class="bi bi-layout-three-columns"></i>
                        <strong>{{ __('dashboard.quick.dining.title') }}</strong>
                        <span>{{ __('dashboard.quick.dining.hint') }}</span>
                    </a>
                @endcan

                @can('manage-inventory')
                    <a class="lr-quick-card" href="{{ route('inventory.index') }}">
                        <i class="bi bi-box-seam"></i>
                        <strong>{{ __('dashboard.quick.inventory.title') }}</strong>
                        <span>{{ __('dashboard.quick.inventory.hint') }}</span>
                    </a>
                @endcan

                @can('manage-users')
                    <a class="lr-quick-card" href="{{ route('users.index') }}">
                        <i class="bi bi-people"></i>
                        <strong>{{ __('dashboard.quick.users.title') }}</strong>
                        <span>{{ __('dashboard.quick.users.hint') }}</span>
                    </a>
                @endcan

                @can('manage-settings')
                    <a class="lr-quick-card" href="{{ route('settings.edit') }}">
                        <i class="bi bi-gear"></i>
                        <strong>{{ __('dashboard.quick.settings.title') }}</strong>
                        <span>{{ __('dashboard.quick.settings.hint') }}</span>
                    </a>
                @endcan

                @can('manage-dining')
                    <a class="lr-quick-card" href="{{ route('dining.qr.index') }}">
                        <i class="bi bi-qr-code"></i>
                        <strong>{{ __('smart_dining.qr.title') }}</strong>
                        <span>{{ __('smart_dining.qr.print_help') }}</span>
                    </a>
                @endcan

                @can('view-service-requests')
                    <a class="lr-quick-card" href="{{ route('attention.index') }}">
                        <i class="bi bi-bell"></i>
                        <strong>{{ __('service_requests.title') }}</strong>
                        <span>{{ __('service_requests.subtitle') }}</span>
                    </a>
                @endcan

                @can('view-reports')
                    <a class="lr-quick-card" href="{{ route('reports.digital') }}">
                        <i class="bi bi-graph-up"></i>
                        <strong>{{ __('digital_analytics.title') }}</strong>
                        <span>{{ __('digital_analytics.subtitle') }}</span>
                    </a>
                @endcan

                @can('view-audit')
                    <a class="lr-quick-card" href="{{ route('audit.index') }}">
                        <i class="bi bi-shield-check"></i>
                        <strong>{{ __('dashboard.quick.audit.title') }}</strong>
                        <span>{{ __('dashboard.quick.audit.hint') }}</span>
                    </a>
                @endcan
            </div>
        </div>
    </section>

    <footer class="lr-developer">
        <span>{{ __('auth.brand_footer') }}</span>
        <span class="lr-developer__dot" aria-hidden="true">·</span>
        <a href="https://leo-systems-py.com" target="_blank" rel="noopener noreferrer">
            {{ __('dashboard.system.website') }}
            <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
        </a>
    </footer>
</div>
