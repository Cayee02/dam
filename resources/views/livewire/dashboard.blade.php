<?php

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\DiningTable;
use App\Models\Product;
use App\Models\TableSession;
use App\Models\RestaurantProfile;
use App\Models\User;
use function Livewire\Volt\{layout, with};

layout('layouts.admin');

with(fn (): array => [
    'profile' => RestaurantProfile::current(),
    'activeUsers' => User::query()->active()->count(),
    'auditCount' => AuditLog::count(),
    'activeProducts' => Product::query()->where('is_available', true)->count(),
    'activeCategories' => Category::query()->where('is_active', true)->count(),
    'activeTables' => DiningTable::query()->where('is_active', true)->count(),
    'activeSessions' => TableSession::query()->whereIn('status', ['open', 'bill_requested'])->count(),
    'phpVersion' => PHP_VERSION,
    'laravelVersion' => app()->version(),
    'databaseName' => config('database.connections.'.config('database.default').'.database'),
]);

?>

<div class="d-grid gap-4">
    <section class="lr-hero">
        <span class="lr-eyebrow text-white-50">{{ __('dashboard.eyebrow') }}</span>
        <h2>{{ __('dashboard.greeting', ['name' => auth()->user()->name]) }}</h2>
        <p>{{ __('dashboard.title') }} {{ __('dashboard.subtitle') }}</p>

        <div class="lr-hero__actions">
            @can('manage-settings')
                <a href="{{ route('settings.edit') }}" class="btn btn-primary btn-lg">
                    <i class="bi bi-sliders2"></i> {{ __('dashboard.complete_profile') }}
                </a>
            @endcan

            @can('manage-users')
                <a href="{{ route('users.index') }}" class="btn btn-soft btn-lg">
                    <i class="bi bi-people"></i> {{ __('dashboard.manage_users') }}
                </a>
            @endcan

            @can('view-audit')
                <a href="{{ route('audit.index') }}" class="btn btn-soft btn-lg">
                    <i class="bi bi-shield-check"></i> {{ __('dashboard.view_audit') }}
                </a>
            @endcan
        </div>
    </section>

    <section class="row g-3">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="lr-stat">
                <span class="lr-stat__icon"><i class="bi bi-people"></i></span>
                <div>
                    <p class="lr-stat__label">{{ __('dashboard.stats.users') }}</p>
                    <p class="lr-stat__value">{{ $activeUsers }}</p>
                    <p class="lr-stat__hint">{{ __('dashboard.stats.users_hint') }}</p>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="lr-stat">
                <span class="lr-stat__icon is-secondary"><i class="bi bi-shield-check"></i></span>
                <div>
                    <p class="lr-stat__label">{{ __('dashboard.stats.audit') }}</p>
                    <p class="lr-stat__value">{{ $auditCount }}</p>
                    <p class="lr-stat__hint">{{ __('dashboard.stats.audit_hint') }}</p>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="lr-stat">
                <span class="lr-stat__icon is-accent"><i class="bi bi-check2-circle"></i></span>
                <div>
                    <p class="lr-stat__label">{{ __('dashboard.stats.profile') }}</p>
                    <p class="lr-stat__value">{{ $profile->completionPercentage() }}%</p>
                    <p class="lr-stat__hint">{{ __('dashboard.stats.profile_hint') }}</p>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="lr-stat">
                <span class="lr-stat__icon is-info"><i class="bi bi-cash-stack"></i></span>
                <div>
                    <p class="lr-stat__label">{{ __('dashboard.stats.currency') }}</p>
                    <p class="lr-stat__value">{{ $profile->base_currency->symbol() }}</p>
                    <p class="lr-stat__hint">{{ $profile->base_currency->label() }}</p>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="lr-stat">
                <span class="lr-stat__icon"><i class="bi bi-bag"></i></span>
                <div>
                    <p class="lr-stat__label">{{ __('dashboard.stats.products') }}</p>
                    <p class="lr-stat__value">{{ $activeProducts }}</p>
                    <p class="lr-stat__hint">{{ __('dashboard.stats.products_hint') }}</p>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="lr-stat">
                <span class="lr-stat__icon is-secondary"><i class="bi bi-tags"></i></span>
                <div>
                    <p class="lr-stat__label">{{ __('dashboard.stats.categories') }}</p>
                    <p class="lr-stat__value">{{ $activeCategories }}</p>
                    <p class="lr-stat__hint">{{ __('dashboard.stats.categories_hint') }}</p>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="lr-stat">
                <span class="lr-stat__icon is-accent"><i class="bi bi-grid-3x3"></i></span>
                <div>
                    <p class="lr-stat__label">{{ __('dashboard.stats.tables') }}</p>
                    <p class="lr-stat__value">{{ $activeTables }}</p>
                    <p class="lr-stat__hint">{{ __('dashboard.stats.tables_hint') }}</p>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="lr-stat">
                <span class="lr-stat__icon is-info"><i class="bi bi-person-fill"></i></span>
                <div>
                    <p class="lr-stat__label">{{ __('dashboard.stats.sessions') }}</p>
                    <p class="lr-stat__value">{{ $activeSessions }}</p>
                    <p class="lr-stat__hint">{{ __('dashboard.stats.sessions_hint') }}</p>
                </div>
            </div>
        </div>
    </section>

    <section class="row g-3">
        <div class="col-12 col-lg-7">
            <div class="lr-card h-100">
                <div class="lr-card__header">
                    <div>
                        <h3>{{ __('dashboard.profile_status') }}</h3>
                        <p>{{ __('dashboard.profile_hint') }}</p>
                    </div>
                    <span class="lr-badge {{ $profile->isConfigured() ? 'lr-badge--active' : 'lr-badge--inactive' }}">
                        {{ $profile->isConfigured() ? __('dashboard.profile_complete') : __('dashboard.profile_pending') }}
                    </span>
                </div>
                <div class="lr-card__body">
                    <div class="d-flex justify-content-between lr-text-small lr-text-muted mb-2">
                        <span>{{ __('dashboard.profile_completion') }}</span>
                        <span class="fw-bold">{{ $profile->completionPercentage() }}%</span>
                    </div>
                    <div class="lr-progress mb-4">
                        <div class="lr-progress__bar" style="width: {{ $profile->completionPercentage() }}%"></div>
                    </div>

                    <ul class="lr-check-list">
                        <li class="{{ filled($profile->commercial_name) ? '' : 'is-pending' }}">
                            <i class="bi {{ filled($profile->commercial_name) ? 'bi-check-circle-fill' : 'bi-circle' }}"></i>
                            <span>{{ __('dashboard.checklist.profile') }}</span>
                        </li>
                        <li class="{{ filled($profile->logo_path) ? '' : 'is-pending' }}">
                            <i class="bi {{ filled($profile->logo_path) ? 'bi-check-circle-fill' : 'bi-circle' }}"></i>
                            <span>{{ __('dashboard.checklist.logo') }}</span>
                        </li>
                        <li>
                            <i class="bi bi-check-circle-fill"></i>
                            <span>{{ __('dashboard.checklist.currency') }}: {{ $profile->base_currency->label() }} · {{ $profile->default_locale }}</span>
                        </li>
                        <li class="{{ $activeProducts > 0 ? '' : 'is-pending' }}">
                            <i class="bi {{ $activeProducts > 0 ? 'bi-check-circle-fill' : 'bi-circle' }}"></i>
                            <span>{{ __('dashboard.checklist.catalog') }}</span>
                        </li>
                        <li class="{{ $activeTables > 0 ? '' : 'is-pending' }}">
                            <i class="bi {{ $activeTables > 0 ? 'bi-check-circle-fill' : 'bi-circle' }}"></i>
                            <span>{{ __('dashboard.checklist.tables') }}</span>
                        </li>
                        <li class="{{ $activeUsers > 1 ? '' : 'is-pending' }}">
                            <i class="bi {{ $activeUsers > 1 ? 'bi-check-circle-fill' : 'bi-circle' }}"></i>
                            <span>{{ __('dashboard.checklist.users') }}</span>
                        </li>
                        <li class="{{ $auditCount > 1 ? '' : 'is-pending' }}">
                            <i class="bi {{ $auditCount > 1 ? 'bi-check-circle-fill' : 'bi-circle' }}"></i>
                            <span>{{ __('dashboard.checklist.audit') }}</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-5">
            <div class="lr-card h-100">
                <div class="lr-card__header">
                    <div>
                        <h3>{{ __('dashboard.system_info') }}</h3>
                        <p>{{ __('common.version') }} {{ config('app.version') }}</p>
                    </div>
                </div>
                <div class="lr-card__body">
                    <div class="d-grid gap-3">
                        <div class="d-flex justify-content-between lr-text-small">
                            <span class="lr-text-muted">{{ __('dashboard.php') }}</span>
                            <span class="fw-semibold">{{ $phpVersion }}</span>
                        </div>
                        <div class="d-flex justify-content-between lr-text-small">
                            <span class="lr-text-muted">{{ __('dashboard.laravel') }}</span>
                            <span class="fw-semibold">{{ $laravelVersion }}</span>
                        </div>
                        <div class="d-flex justify-content-between lr-text-small">
                            <span class="lr-text-muted">{{ __('dashboard.database') }}</span>
                            <span class="fw-semibold text-break">{{ $databaseName }}</span>
                        </div>
                        <div class="d-flex justify-content-between lr-text-small">
                            <span class="lr-text-muted">{{ __('dashboard.currency') }}</span>
                            <span class="fw-semibold">{{ $profile->base_currency->value }} ({{ $profile->base_currency->symbol() }})</span>
                        </div>
                        <div class="d-flex justify-content-between lr-text-small">
                            <span class="lr-text-muted">{{ __('dashboard.locale') }}</span>
                            <span class="fw-semibold">{{ strtoupper($profile->default_locale) }} · {{ strtoupper(app()->getLocale()) }}</span>
                        </div>
                        <div class="d-flex justify-content-between lr-text-small">
                            <span class="lr-text-muted">{{ __('dashboard.timezone') }}</span>
                            <span class="fw-semibold">{{ $profile->timezone }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="lr-card">
        <div class="lr-card__header">
            <div>
                <h3>{{ __('dashboard.roadmap') }}</h3>
                <p>{{ __('dashboard.next_steps') }}</p>
            </div>
        </div>
        <div class="lr-card__body">
            <ul class="lr-roadmap row g-2 row-cols-1 row-cols-xl-2">
                @foreach (['00', '01', '02', '03', '04', '05', '06', '07', '08', '09'] as $phase)
                    <li class="col {{ in_array($phase, ['00', '01', '02', '03'], true) ? 'is-done' : ($phase === '04' ? 'is-active' : '') }}">
                        <span class="lr-roadmap__num">{{ $phase }}</span>
                        <span class="lr-roadmap__body">
                            <strong>{{ __('dashboard.phases.'.$phase) }}</strong>
                            <span>
                                {{ __('dashboard.phase_status.'.(in_array($phase, ['00', '01', '02', '03'], true) ? 'completed' : ($phase === '04' ? 'active' : 'planned'))) }}
                            </span>
                        </span>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
</div>
