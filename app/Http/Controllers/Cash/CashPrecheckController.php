<?php

namespace App\Http\Controllers\Cash;

use App\Http\Controllers\Controller;
use App\Models\Precheck;
use App\Models\RestaurantProfile;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class CashPrecheckController extends Controller
{
    public function __invoke(Request $request, Precheck $precheck): Response
    {
        Gate::authorize('print-precheck');

        $precheck->load(['order.session.table', 'order.items.modifiers', 'creator']);

        return response()->view('cash.precheck-print', [
            'precheck' => $precheck,
            'restaurant' => RestaurantProfile::current(),
            'copy' => $request->boolean('copy') || $precheck->reprint_count > 0,
        ]);
    }
}
