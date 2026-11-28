<?php

namespace App\Http\Controllers\Dining;

use App\Http\Controllers\Controller;
use App\Models\TableQrCode;
use App\Services\TableQrService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class TableQrController extends Controller
{
    public function png(TableQrCode $qr, TableQrService $service): Response
    {
        Gate::authorize('manage-dining');

        abort_unless($qr->status->value === 'active', 404);

        return response($service->png($qr), 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => 'attachment; filename="mesa-'.($qr->table?->name ?? $qr->id).'.png"',
        ]);
    }

    public function pdf(TableQrService $service): Response
    {
        Gate::authorize('manage-dining');

        $codes = TableQrCode::query()
            ->with('table')
            ->where('status', 'active')
            ->get()
            ->sortBy(fn (TableQrCode $qr) => $qr->table?->name ?? '');

        return response($service->pdf($codes), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="qr-mesas-'.now()->toDateString().'.pdf"',
        ]);
    }
}
