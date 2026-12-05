<?php

namespace App\Http\Controllers\Cash;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\RestaurantProfile;
use App\Services\PrintPresentationService;
use Brick\Math\BigDecimal;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class CashOrderTicketController extends Controller
{
    public function __invoke(Order $order): Response
    {
        Gate::authorize('charge');

        $order->load([
            'creator',
            'session.table',
            'items.product.translations',
            'items.modifiers.modifier',
            'payments.method.translations',
            'payments.refunds',
            'payments.creator',
        ]);

        abort_unless(
            BigDecimal::of($order->balance())->compareTo(BigDecimal::zero()) <= 0,
            403,
            __('cash.orders.only_settled'),
        );

        return response()->view('cash.order-ticket', [
            'order' => $order,
            'restaurant' => RestaurantProfile::current(),
            'settings' => app(PrintPresentationService::class)->settings(),
        ]);
    }
}
