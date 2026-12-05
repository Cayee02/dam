<?php

namespace App\Http\Controllers\Cash;

use App\Enums\Currency;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\RestaurantProfile;
use App\Services\CurrencyService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class CashPaymentReceiptController extends Controller
{
    public function __invoke(Payment $payment): Response
    {
        Gate::authorize('charge');

        $payment->load([
            'method.translations',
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

        foreach ([Currency::USD, Currency::BRL] as $currency) {
            try {
                $equivalents[] = [
                    'currency' => $currency,
                    'value' => $currency->format(
                        $service->convert($payment->amount_base, $restaurant->base_currency, $currency),
                        app()->getLocale(),
                    ),
                ];
            } catch (\RuntimeException $exception) {
                // Sin tasa cargada no se muestra la equivalencia.
            }
        }

        $dailyRates = [];

        if ($settings['daily_rates'] ?? false) {
            foreach ([Currency::USD, Currency::BRL] as $currency) {
                try {
                    $dailyRates[] = [
                        'currency' => $currency,
                        'rate' => $currency->format(
                            $service->rate($currency, $restaurant->base_currency),
                            app()->getLocale(),
                        ),
                    ];
                } catch (\RuntimeException $exception) {
                    // Sin tasa cargada no se muestra la cotización.
                }
            }
        }

        return response()->view('cash.payment-receipt', [
            'payment' => $payment,
            'restaurant' => $restaurant,
            'settings' => $settings,
            'equivalents' => $equivalents,
            'dailyRates' => $dailyRates,
        ]);
    }
}
