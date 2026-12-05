<?php

namespace App\Http\Controllers\Cash;

use App\Enums\Currency;
use App\Http\Controllers\Controller;
use App\Models\Precheck;
use App\Models\RestaurantProfile;
use App\Services\CurrencyService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class CashPrecheckController extends Controller
{
    public function __invoke(Request $request, Precheck $precheck): Response
    {
        Gate::authorize('print-precheck');

        $precheck->load([
            'creator',
            'order.creator',
            'order.session.table',
            'order.items.product.translations',
            'order.items.modifiers.modifier',
        ]);

        $restaurant = RestaurantProfile::current();
        $settings = $restaurant->salesPrintSettings();
        $service = app(CurrencyService::class);
        $equivalents = [];
        $dailyRates = [];

        foreach ([Currency::USD, Currency::BRL] as $currency) {
            try {
                if ($settings['currency_equivalents'] ?? false) {
                    $equivalents[] = [
                        'currency' => $currency,
                        'value' => $currency->format(
                            $service->convert($precheck->order->total(), $precheck->order->currency, $currency),
                            app()->getLocale(),
                        ),
                    ];
                }

                if ($settings['daily_rates'] ?? false) {
                    $dailyRates[] = [
                        'currency' => $currency,
                        'rate' => $currency->format(
                            $service->rate($currency, $restaurant->base_currency),
                            app()->getLocale(),
                        ),
                    ];
                }
            } catch (\RuntimeException $exception) {
                // Sin tasa cargada no se muestra la equivalencia.
            }
        }

        return response()->view('cash.precheck-print', [
            'precheck' => $precheck,
            'restaurant' => $restaurant,
            'settings' => $settings,
            'equivalents' => $equivalents,
            'dailyRates' => $dailyRates,
            'copy' => $request->boolean('copy') || $precheck->reprint_count > 0,
        ]);
    }
}
