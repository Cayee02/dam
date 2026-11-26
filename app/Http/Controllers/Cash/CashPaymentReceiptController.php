<?php

namespace App\Http\Controllers\Cash;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\RestaurantProfile;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class CashPaymentReceiptController extends Controller
{
    public function __invoke(Payment $payment): Response
    {
        Gate::authorize('charge');

        $payment->load(['method', 'order.session.table', 'creator']);

        return response()->view('cash.payment-receipt', [
            'payment' => $payment,
            'restaurant' => RestaurantProfile::current(),
        ]);
    }
}
