<?php

use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Cash\CashOrderTicketController;
use App\Http\Controllers\Cash\CashPaymentReceiptController;
use App\Http\Controllers\Cash\CashPrecheckController;
use App\Http\Controllers\Dining\TableQrController;
use App\Http\Controllers\DocsController;
use App\Http\Controllers\Kitchen\KitchenTicketPrintController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\Pwa\ManifestController;
use App\Http\Controllers\Pwa\PortalManifestController;
use App\Http\Controllers\Reports\ConsumptionsPdfExportController;
use App\Http\Controllers\Reports\ConsumptionsPrintController;
use App\Http\Controllers\Reports\ConsumptionsXlsxExportController;
use App\Http\Controllers\Reports\SalesPdfExportController;
use App\Http\Controllers\Reports\SalesXlsxExportController;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Route::get('/locale/{locale}', LocaleController::class)->name('locale.update');
Route::get('/manifest.webmanifest', ManifestController::class)->name('pwa.manifest');

Route::middleware('throttle:portal')->group(function () {
    Route::get('/mesa/{token}/manifest.webmanifest', PortalManifestController::class)
        ->name('portal.manifest');
    Volt::route('/mesa/{token}', 'portal.welcome')->name('portal.table');
    Volt::route('/mesa/{token}/menu', 'portal.menu')->name('portal.menu');
    Volt::route('/mesa/{token}/cuenta', 'portal.bill')->name('portal.bill');
    Volt::route('/mesa/{token}/carrito', 'portal.cart')->name('portal.cart');
    Volt::route('/mesa/{token}/estado', 'portal.status')->name('portal.status');
});

Route::middleware('guest')->group(function () {
    Volt::route('/login', 'auth.login')->name('login');
    Volt::route('/forgot-password', 'auth.forgot-password')->name('password.request');
    Volt::route('/reset-password/{token}', 'auth.reset-password')->name('password.reset');
});

Route::post('/logout', LogoutController::class)
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'can:access-admin'])->group(function () {
    Volt::route('/', 'dashboard')->name('dashboard');

    Volt::route('/profile', 'profile.edit')->name('profile.edit');

    Route::redirect('/pos', '/pos/tables');

    Route::middleware('can:operate-pos')->group(function () {
        Volt::route('/pos/tables', 'pos.tables')->name('pos.tables');
        Volt::route('/pos/session/{tableSession}', 'pos.session')->name('pos.session');
    });

    Route::middleware('can:view-service-requests')->group(function () {
        Volt::route('/attention', 'attention.index')->name('attention.index');
    });

    Route::get('/docs', [DocsController::class, 'index'])->name('docs.index');
    Route::get('/docs/{slug}', [DocsController::class, 'show'])->name('docs.show');

    Route::middleware('can:charge')->group(function () {
        Volt::route('/cash', 'cash.index')->name('cash.index');
        Volt::route('/cash/orders', 'cash.orders')->name('cash.orders');
        Volt::route('/cash/orders/{order}', 'cash.checkout')->name('cash.checkout');
        Route::get('/cash/payments/{payment}/receipt', CashPaymentReceiptController::class)->name('cash.payment.receipt');
        Route::get('/cash/orders/{order}/ticket', CashOrderTicketController::class)->name('cash.order.ticket');
    });

    Route::get('/cash/prechecks/{precheck}/print', CashPrecheckController::class)
        ->middleware('can:print-precheck')
        ->name('cash.precheck.print');

    Route::middleware('can:view-kitchen')->group(function () {
        Volt::route('/kitchen', 'kitchen.board')->name('kitchen.board');
        Route::get('/kitchen/tickets/{kitchenTicket}/print', KitchenTicketPrintController::class)->name('kitchen.ticket.print');
    });

    Route::middleware('can:manage-settings')->group(function () {
        Volt::route('/kitchen/stations', 'kitchen.stations')->name('kitchen.stations.index');
    });

    Route::middleware('can:view-reports')->group(function () {
        Volt::route('/reports', 'reports.index')->name('reports.index');
        Volt::route('/reports/sales', 'reports.sales')->name('reports.sales');
        Volt::route('/reports/consumptions', 'reports.consumptions')->name('reports.consumptions');
        Volt::route('/reports/digital', 'reports.digital')->name('reports.digital');

        Route::middleware('throttle:exports')->group(function () {
            Route::get('/reports/sales/export/xlsx', SalesXlsxExportController::class)->name('reports.sales.export.xlsx');
            Route::get('/reports/sales/export/pdf', SalesPdfExportController::class)->name('reports.sales.export.pdf');
            Route::get('/reports/consumptions/export/xlsx', ConsumptionsXlsxExportController::class)->name('reports.consumptions.export.xlsx');
            Route::get('/reports/consumptions/export/pdf', ConsumptionsPdfExportController::class)->name('reports.consumptions.export.pdf');
        });

        Route::get('/reports/consumptions/print/a4', [ConsumptionsPrintController::class, 'a4'])
            ->name('reports.consumptions.print.a4');
        Route::get('/reports/consumptions/print/thermal', [ConsumptionsPrintController::class, 'thermal'])
            ->name('reports.consumptions.print.thermal');
    });

    Route::middleware('can:view-cash-report')->group(function () {
        Volt::route('/reports/cash', 'reports.cash')->name('reports.cash');
    });

    Route::middleware('can:manage-inventory')->group(function () {
        Volt::route('/inventory', 'inventory.index')->name('inventory.index');
    });

    Route::middleware('can:manage-dining')->group(function () {
        Volt::route('/dining/areas', 'dining.areas')->name('dining.areas.index');
        Volt::route('/dining/tables', 'dining.tables')->name('dining.tables.index');
        Volt::route('/dining/qr-codes', 'dining.qr-codes')->name('dining.qr.index');
        Route::get('/dining/qr-codes/pdf', [TableQrController::class, 'pdf'])->name('dining.qr.pdf');
        Route::get('/dining/qr-codes/{qr}/png', [TableQrController::class, 'png'])->name('dining.qr.png');
    });

    Volt::route('/catalog/preview', 'catalog.preview')->name('catalog.preview');

    Route::middleware('can:manage-catalog')->group(function () {
        Volt::route('/catalog/products', 'catalog.products')->name('catalog.products.index');
        Volt::route('/catalog/categories', 'catalog.categories')->name('catalog.categories.index');
        Volt::route('/catalog/modifier-groups', 'catalog.modifier-groups')->name('catalog.modifier-groups.index');
        Volt::route('/catalog/modifiers', 'catalog.modifiers')->name('catalog.modifiers.index');
    });

    Route::middleware('can:manage-settings')->group(function () {
        Volt::route('/settings', 'admin.settings')->name('settings.edit');
        Volt::route('/settings/payment-methods', 'settings.payment-methods')->name('settings.payment-methods');
        Volt::route('/settings/exchange-rates', 'settings.exchange-rates')->name('settings.exchange-rates');
        Volt::route('/settings/sales-print', 'settings.sales-print')->name('settings.sales-print');
        Volt::route('/settings/printers', 'settings.printers')->name('settings.printers');
        Volt::route('/settings/smart-dining', 'settings.smart-dining')->name('settings.smart-dining');
    });

    Route::middleware('can:manage-users')->group(function () {
        Volt::route('/users', 'admin.users')->name('users.index');
    });

    Route::middleware('can:view-audit')->group(function () {
        Volt::route('/audit', 'admin.audit')->name('audit.index');
    });
});
