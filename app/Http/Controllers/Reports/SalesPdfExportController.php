<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Services\Export\PdfDocument;
use App\Services\ReportService;
use App\Support\Money;
use App\Support\Quantity;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SalesPdfExportController extends Controller
{
    public function __invoke(Request $request, ReportService $service): Response
    {
        $filters = $request->only(['from', 'to', 'product_id', 'payment_method_id', 'user_id']);
        $data = $service->sales($filters);
        $from = (string) ($filters['from'] ?? '');
        $to = (string) ($filters['to'] ?? '');

        $pdf = new PdfDocument(true);
        $this->header($pdf, $from, $to);

        $kpis = [
            [__('reports.daily.gross'), Money::format($data['gross'])],
            [__('reports.daily.refunds'), Money::format($data['refunded'])],
            [__('reports.daily.net'), Money::format($data['net'])],
            [__('reports.sales.items_sold'), $this->itemsSold($data['products'])],
        ];

        $this->kpis($pdf, $kpis);

        $this->section($pdf, 36, 176, __('reports.sales.top_products'));
        $rows = [];
        foreach ($data['products'] as $row) {
            $rows[] = [
                $row['name'],
                Quantity::format($row['quantity']),
                Money::format($row['total']),
            ];
        }
        if ($rows === []) {
            $rows[] = [__('reports.empty'), '', ''];
        }
        $this->table($pdf, 36, 196, 500, [__('reports.fields.product'), __('reports.sales.quantity'), __('reports.fields.amount')], $rows, [0.60, 0.14, 0.26]);

        $this->section($pdf, 556, 176, __('reports.sales.methods'));
        $methodRows = [];
        foreach ($data['methods'] as $row) {
            $methodRows[] = [$row['name'], (string) $row['count'], Money::format($row['total'])];
        }
        if ($methodRows === []) {
            $methodRows[] = [__('reports.empty'), '', ''];
        }
        $this->table($pdf, 556, 196, 250, [__('reports.fields.method'), __('reports.fields.count'), __('reports.fields.amount')], $methodRows, [0.52, 0.12, 0.36], 9);

        $usersY = 196 + 30 + count($methodRows) * 20 + 26;
        $this->section($pdf, 556, $usersY - 20, __('reports.sales.users'));
        $userRows = [];
        foreach ($data['users'] as $row) {
            $userRows[] = [$row['name'], Money::format($row['total'])];
        }
        if ($userRows === []) {
            $userRows[] = [__('reports.empty'), ''];
        }
        $this->table($pdf, 556, $usersY, 250, [__('reports.fields.user'), __('reports.fields.amount')], $userRows, [0.55, 0.45], 9);

        $pdf->line(36, 566, 806, 566);
        $pdf->text(36, 580, 'Leo Restaurant · '.now()->translatedFormat('d M Y H:i'), 8, false, [0.45, 0.44, 0.42]);
        $pdf->text($pdf->width() - 250, 580, 'Desarrollado por Leo Systems', 8, false, [0.45, 0.44, 0.42]);

        $path = tempnam(sys_get_temp_dir(), 'ventas-').'.pdf';

        try {
            $pdf->save($path);
            $content = (string) file_get_contents($path);
        } finally {
            @unlink($path);
        }

        $filename = 'ventas-'.now()->toDateString().'.pdf';

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /** @param array<int, array{quantity: string}> $products */
    private function itemsSold(array $products): string
    {
        $total = 0.0;

        foreach ($products as $row) {
            $total += (float) $row['quantity'];
        }

        return Quantity::format((string) $total);
    }

    private function header(PdfDocument $pdf, string $from, string $to): void
    {
        $pdf->rect(0, 0, $pdf->width(), 62, [0.722, 0.227, 0.176]);
        $pdf->text(36, 28, __('reports.sales.title'), 17, true, [1, 1, 1]);
        $pdf->text(36, 48, __('reports.sales.period').': '.$from.' — '.$to, 9, false, [1, 1, 1]);
        $pdf->text($pdf->width() - 230, 30, 'Leo Systems · leo-systems-py.com', 9, false, [1, 1, 1]);
    }

    /** @param array<int, array{0: string, 1: string}> $kpis */
    private function kpis(PdfDocument $pdf, array $kpis): void
    {
        $gap = 10;
        $width = ($pdf->width() - 72 - $gap * 3) / 4;

        foreach ($kpis as $index => [$label, $value]) {
            $x = 36 + $index * ($width + $gap);
            $pdf->rect($x, 80, $width, 56, [0.98, 0.97, 0.95]);
            $pdf->text($x + 12, 101, mb_strtoupper($label), 8, true, [0.45, 0.44, 0.42]);
            $pdf->text($x + 12, 124, $value, 14, true, [0.12, 0.11, 0.10]);
        }
    }

    private function section(PdfDocument $pdf, float $x, float $y, string $title): void
    {
        $pdf->rect($x, $y, 4, 14, [0.722, 0.227, 0.176]);
        $pdf->text($x + 10, $y + 11, $title, 12, true);
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, string>>  $rows
     * @param  array<int, float>  $ratios
     */
    private function table(PdfDocument $pdf, float $x, float $y, float $width, array $headers, array $rows, array $ratios, float $fontSize = 9): void
    {
        $pdf->rect($x, $y, $width, 22, [0.92, 0.91, 0.88]);

        $offset = 0.0;
        foreach ($headers as $index => $header) {
            $colWidth = $width * $ratios[$index];
            $pdf->text($x + $offset + 6, $y + 15, mb_strtoupper($header), 8, true, [0.35, 0.34, 0.32]);
            $offset += $colWidth;
        }

        foreach ($rows as $rowIndex => $row) {
            $rowY = $y + 22 + $rowIndex * 20;

            if ($rowIndex % 2 === 1) {
                $pdf->rect($x, $rowY, $width, 20, [0.985, 0.98, 0.965]);
            }

            $offset = 0.0;
            foreach ($row as $index => $value) {
                $colWidth = ($width * $ratios[$index]) ?? 60;
                $text = mb_strimwidth((string) $value, 0, max(12, (int) ($colWidth / ($fontSize * 0.52))), '…', 'UTF-8');
                $textX = $index > 0
                    ? $x + $offset + $colWidth - 8 - strlen($text) * $fontSize * 0.52
                    : $x + $offset + 6;
                $pdf->text(max($x + 4, $textX), $rowY + 14, $text, $fontSize);
                $offset += $colWidth;
            }

            $pdf->line($x, $rowY + 20, $x + $width, $rowY + 20, [0.9, 0.89, 0.86], 0.4);
        }
    }
}
