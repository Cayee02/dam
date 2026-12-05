<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Services\Export\XlsxExporter;
use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ConsumptionsXlsxExportController extends Controller
{
    public function __invoke(Request $request, ReportService $service): Response
    {
        $date = $this->date($request);
        $data = $service->consumptions($date);

        $consumptions = [[
            __('reports.consumptions.client'),
            __('reports.consumptions.table'),
            __('reports.consumptions.area'),
            __('reports.consumptions.waiter'),
            __('reports.consumptions.order'),
            __('reports.consumptions.time'),
            __('reports.consumptions.guests'),
            __('reports.consumptions.status'),
            __('reports.consumptions.payment_state'),
            __('reports.consumptions.items_count'),
            __('reports.consumptions.subtotal'),
            __('reports.consumptions.service_charge'),
            __('reports.consumptions.discount'),
            __('reports.consumptions.total'),
            __('reports.consumptions.paid'),
            __('reports.consumptions.balance'),
            __('reports.consumptions.currency'),
        ]];

        foreach ($data['consumptions'] as $row) {
            $consumptions[] = [
                $row['client_number'],
                $row['table'],
                $row['area'],
                $row['waiter'],
                $row['order']->id,
                $row['created_at']->format('H:i'),
                $row['guest_count'],
                $row['order']->status->label(),
                __('reports.consumptions.payment_states.'.$row['payment_state']),
                $row['items_count'],
                $row['subtotal'],
                $row['service_charge'],
                $row['discount'],
                $row['total'],
                $row['paid'],
                $row['balance'],
                $row['order']->currency->value,
            ];
        }

        $details = [[
            __('reports.consumptions.table'),
            __('reports.consumptions.client'),
            __('reports.consumptions.order'),
            __('reports.consumptions.time'),
            __('reports.consumptions.product'),
            __('reports.consumptions.menu_code'),
            __('reports.consumptions.quantity'),
            __('reports.consumptions.unit_price'),
            __('reports.consumptions.modifiers'),
            __('reports.consumptions.line_total'),
            __('reports.consumptions.item_status'),
            __('reports.consumptions.waiter'),
            __('reports.consumptions.added_by'),
            __('reports.consumptions.added_at'),
        ]];

        foreach ($data['consumptions'] as $row) {
            foreach ($row['order']->items as $item) {
                $details[] = [
                    $row['table'],
                    $row['client_number'],
                    $row['order']->id,
                    $row['created_at']->format('H:i'),
                    $item->product_name,
                    $item->menu_code,
                    $item->quantity,
                    $item->unit_price,
                    $item->modifiers->pluck('modifier_name')->implode(', '),
                    $item->lineTotal(),
                    $item->status->label(),
                    $row['waiter'],
                    $item->addedBy?->name,
                    $item->added_at?->format('Y-m-d H:i'),
                ];
            }
        }

        $payments = [[
            __('reports.consumptions.table'),
            __('reports.consumptions.client'),
            __('reports.consumptions.order'),
            __('reports.consumptions.method'),
            __('reports.consumptions.currency'),
            __('reports.consumptions.amount'),
            __('reports.consumptions.payment_status'),
            __('reports.consumptions.confirmed_at'),
            __('reports.consumptions.user'),
        ]];

        foreach ($data['consumptions'] as $row) {
            foreach ($row['order']->payments as $payment) {
                $payments[] = [
                    $row['table'],
                    $row['client_number'],
                    $row['order']->id,
                    $payment->method->translate('name', app()->getLocale()),
                    $payment->currency->value,
                    $payment->amount,
                    $payment->status->label(),
                    $payment->confirmed_at?->format('Y-m-d H:i'),
                    $payment->creator?->name,
                ];
            }
        }

        $path = tempnam(sys_get_temp_dir(), 'consumos-').'.xlsx';

        try {
            XlsxExporter::write($path, [
                [
                    'name' => __('reports.consumptions.title'),
                    'rows' => $consumptions,
                    'widths' => [10, 14, 18, 24, 10, 8, 10, 16, 16, 10, 16, 16, 16, 16, 16, 16, 10],
                    'money' => [false, false, false, false, false, false, false, false, false, false, true, true, true, true, true, true, false],
                ],
                [
                    'name' => __('reports.consumptions.detail'),
                    'rows' => $details,
                    'widths' => [14, 10, 10, 8, 34, 12, 10, 16, 28, 16, 16, 24, 24, 18],
                    'money' => [false, false, false, false, false, false, false, true, false, true, false, false, false, false],
                ],
                [
                    'name' => __('reports.consumptions.payments'),
                    'rows' => $payments,
                    'widths' => [14, 10, 10, 24, 10, 16, 18, 18, 24],
                    'money' => [false, false, false, false, false, true, false, false, false],
                ],
            ]);
            $content = (string) file_get_contents($path);
        } finally {
            @unlink($path);
        }

        return response($content, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="consumos-'.$date->toDateString().'.xlsx"',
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
