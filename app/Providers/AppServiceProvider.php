<?php

namespace App\Providers;

use App\Contracts\Fiscal\FiscalAdapter;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\SetLocale;
use App\Models\RestaurantProfile;
use App\Services\Fiscal\DisabledFiscalAdapter;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(FiscalAdapter::class, function (): FiscalAdapter {
            return new DisabledFiscalAdapter;
        });
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        Gate::define('access-admin', fn ($user) => $user->is_active && $user->role->canAccessPanel());
        Gate::define('manage-settings', fn ($user) => $user->is_active && $user->role->canManageSettings());
        Gate::define('manage-users', fn ($user) => $user->is_active && $user->role->canManageUsers());
        Gate::define('manage-catalog', fn ($user) => $user->is_active && $user->role->canManageSettings());
        Gate::define('manage-dining', fn ($user) => $user->is_active && $user->role->canManageSettings());
        Gate::define('view-audit', fn ($user) => $user->is_active && $user->role->canViewAudit());
        Gate::define('operate-pos', fn ($user) => $user->is_active && $user->role->canOperatePos());
        Gate::define('charge', fn ($user) => $user->is_active && $user->role->canCharge());
        Gate::define('print-precheck', fn ($user) => $user->is_active
            && ($user->role->canCharge() || $user->role->canOperatePos()));
        Gate::define('view-service-requests', fn ($user) => $user->is_active
            && ($user->role->canOperatePos() || $user->role->canViewKitchen()));
        Gate::define('view-kitchen', fn ($user) => $user->is_active && $user->role->canViewKitchen());
        Gate::define('manage-kitchen', fn ($user) => $user->is_active && $user->role->canManageKitchen());
        Gate::define('cancel-order-item', fn ($user) => $user->is_active && $user->role->canCancelItem());
        Gate::define('refund', fn ($user) => $user->is_active && $user->role->canRefund());
        Gate::define('manage-inventory', fn ($user) => $user->is_active && $user->role->canManageSettings());
        Gate::define('view-reports', fn ($user) => $user->is_active && $user->role->canViewReports());
        Gate::define('view-cash-report', fn ($user) => $user->is_active && $user->role->canViewCashReport());

        View::composer('layouts.*', function ($view): void {
            $view->with('restaurant', RestaurantProfile::current());
        });

        View::composer('layouts.portal', function ($view): void {
            $token = request()->route('token');
            $view->with([
                'manifestUrl' => $token && is_string($token)
                    ? route('portal.manifest', ['token' => $token])
                    : route('pwa.manifest'),
                'showBrand' => (bool) (RestaurantProfile::current()->smartDiningSettings()['brand_enabled'] ?? true),
                'installLabel' => __('portal.install'),
            ]);
        });

        Livewire::addPersistentMiddleware([
            SetLocale::class,
            EnsureUserIsActive::class,
        ]);
    }
}
