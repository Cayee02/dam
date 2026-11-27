<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Services\ReportService;
use App\Support\Money;
use App\Support\Quantity;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SalesExportController extends Controller
{
    public function __invoke(Request $request, ReportService $service): StreamedResponse
    {
        $data = $service->sales($request->only(['from', 'to', 'product_id', 'payment_method_id', 'user_id']));

        return response()->streamDownload(function () use ($data): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [__('reports.sales.products')]);
            fputcsv($handle, [__('reports.fields.product'), __('reports.sales.quantity'), __('reports.fields.amount')]);

            foreach ($data['products'] as $row) {
                fputcsv($handle, [$row['name'], Quantity::format($row['quantity']), Money::format($row['total'])]);
            }

            fputcsv($handle, []);
            fputcsv($handle, [__('reports.daily.gross'), Money::format($data['gross'])]);
            fputcsv($handle, [__('reports.daily.refunds'), Money::format($data['refunded'])]);
            fputcsv($handle, [__('reports.daily.net'), Money::format($data['net'])]);

            fclose($handle);
        }, 'ventas-'.now()->toDateString().'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
