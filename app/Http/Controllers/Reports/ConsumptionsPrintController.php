<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\RestaurantProfile;
use App\Services\PrintPresentationService;
use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ConsumptionsPrintController extends Controller
{
    public function a4(Request $request, ReportService $service): Response
    {
        $date = $this->date($request);

        return response()->view('reports.consumptions-a4', [
            'data' => $service->consumptions($date),
            'date' => $date,
            'restaurant' => RestaurantProfile::current(),
        ]);
    }

    public function thermal(Request $request, ReportService $service): Response
    {
        $date = $this->date($request);
        $settings = app(PrintPresentationService::class)->settings();
        $settings['paper'] = '80';
        $settings['copies'] = 1;
        $settings['auto_print'] = false;

        return response()->view('reports.consumptions-thermal', [
            'data' => $service->consumptions($date),
            'date' => $date,
            'restaurant' => RestaurantProfile::current(),
            'settings' => $settings,
        ]);
    }

    private function date(Request $request): Carbon
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        return isset($validated['date'])
            ? Carbon::createFromFormat('Y-m-d', $validated['date'])->startOfDay()
            : now()->startOfDay();
    }
}
