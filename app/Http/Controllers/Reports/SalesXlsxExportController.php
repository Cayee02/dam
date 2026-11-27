<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\RestaurantProfile;
use App\Services\Export\XlsxExporter;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SalesXlsxExportController extends Controller
{
    public function __invoke(Request $request, ReportService $service): Response
    {
        $filters = $request->only(['from', 'to', 'product_id', 'payment_method_id', 'user_id']);
        $data = $service->sales($filters);
        $currency = RestaurantProfile::current()->base_currency->value;
        $period = ($filters['from'] ?? '').' — '.($filters['to'] ?? '');

        $products = [['Producto', 'Cantidad', 'Total ('.$currency.')']];
        foreach ($data['products'] as $row) {
            $products[] = [$row['name'], (float) $row['quantity'], (float) $row['total']];
        }

        $methods = [['Método de pago', 'Cantidad', 'Total ('.$currency.')']];
        foreach ($data['methods'] as $row) {
            $methods[] = [$row['name'], $row['count'], (float) $row['total']];
        }

        $users = [['Usuario', 'Total ('.$currency.')']];
        foreach ($data['users'] as $row) {
            $users[] = [$row['name'], (float) $row['total']];
        }

        $summary = [
            ['Concepto', 'Importe ('.$currency.')'],
            ['Período', $period],
            ['Ventas brutas', (float) $data['gross']],
            ['Reembolsos', (float) $data['refunded']],
            ['Neto', (float) $data['net']],
        ];

        $path = tempnam(sys_get_temp_dir(), 'ventas-').'.xlsx';

        try {
            XlsxExporter::write($path, [
                ['name' => 'Resumen', 'rows' => $summary, 'widths' => [28, 26], 'money' => [false, true]],
                ['name' => 'Productos', 'rows' => $products, 'widths' => [42, 14, 20], 'money' => [false, false, true]],
                ['name' => 'Metodos de pago', 'rows' => $methods, 'widths' => [32, 14, 20], 'money' => [false, false, true]],
                ['name' => 'Usuarios', 'rows' => $users, 'widths' => [34, 20], 'money' => [false, true]],
            ]);
            $content = (string) file_get_contents($path);
        } finally {
            @unlink($path);
        }

        $filename = 'ventas-'.now()->toDateString().'.xlsx';

        return response($content, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
