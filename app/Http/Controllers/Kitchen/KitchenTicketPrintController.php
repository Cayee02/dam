<?php

namespace App\Http\Controllers\Kitchen;

use App\Http\Controllers\Controller;
use App\Models\KitchenTicket;
use App\Models\RestaurantProfile;
use App\Services\PrintPresentationService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class KitchenTicketPrintController extends Controller
{
    public function __invoke(Request $request, KitchenTicket $kitchenTicket): Response
    {
        Gate::authorize('view-kitchen');

        $kitchenTicket->load([
            'station.translations',
            'creator',
            'order.session.table',
            'items.orderItem.product.translations',
        ]);

        return response()->view('kitchen.print', [
            'ticket' => $kitchenTicket,
            'restaurant' => RestaurantProfile::current(),
            'settings' => app(PrintPresentationService::class)->settings($kitchenTicket->station),
            'copy' => $request->boolean('copy') || $kitchenTicket->reprint_count > 0,
        ]);
    }
}
