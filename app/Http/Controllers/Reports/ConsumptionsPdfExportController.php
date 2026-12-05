<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use App\Models\RestaurantProfile;
use App\Services\Export\PdfDocument;
use App\Services\ReportService;
use App\Support\Quantity;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ConsumptionsPdfExportController extends Controller
{
    public function __invoke(Request $request, ReportService $service): Response
    {
        $date = $this->date($request);
        $data = $service->consumptions($date);
        $restaurant = RestaurantProfile::current();

        $pdf = new PdfDocument(true);
        $page = 1;
        $this->pageHeader($pdf, $restaurant, $date, $data);
        $y = 158;

        if ($data['consumptions'] === []) {
            $pdf->text(36, $y, __('reports.consumptions.empty'), 11);
        }

        foreach ($data['consumptions'] as $row) {
            if ($y + 55 > $pdf->height() - 36) {
                $this->pageFooter($pdf, $page);
                $pdf->newPage();
                $page++;
                $this->continuationHeader($pdf, $restaurant, $date, $page);
                $y = 72;
            }

            $this->consumptionHeader($pdf, $row, $y);
            $y += 20;

            foreach ($row['items'] as $item) {
                $extraLines = $item->modifiers->count() + ($item->observation ? 1 : 0);
                $height = 15 + ($extraLines * 11);

                if ($y + $height > $pdf->height() - 36) {
                    $this->pageFooter($pdf, $page);
                    $pdf->newPage();
                    $page++;
                    $this->continuationHeader($pdf, $restaurant, $date, $page);
                    $y = 72;
                    $pdf->text(40, $y, $row['label'].' · '.__('reports.consumptions.continued'), 8, true, [0.45, 0.44, 0.42]);
                    $y += 14;
                }

                $this->itemLine($pdf, $item, $y);
                $y += 15;

                foreach ($item->modifiers as $modifier) {
                    $pdf->text(48, $y, '+ '.mb_strimwidth($modifier->modifier_name, 0, 80, '…', 'UTF-8'), 8, false, [0.45, 0.44, 0.42]);
                    $y += 11;
                }

                if ($item->observation) {
                    $pdf->text(48, $y, '※ '.mb_strimwidth($item->observation, 0, 90, '…', 'UTF-8'), 8, false, [0.45, 0.44, 0.42]);
                    $y += 11;
                }
            }

            $y += 4;
            $pdf->line(36, $y, $pdf->width() - 36, $y, [0.85, 0.83, 0.79], 0.5);
            $y += 10;
        }

        $this->pageFooter($pdf, $page);

        $path = tempnam(sys_get_temp_dir(), 'consumos-').'.pdf';

        try {
            $pdf->save($path);
            $content = (string) file_get_contents($path);
        } finally {
            @unlink($path);
        }

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="consumos-'.$date->toDateString().'.pdf"',
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function pageHeader(PdfDocument $pdf, RestaurantProfile $restaurant, Carbon $date, array $data): void
    {
        $pdf->rect(0, 0, $pdf->width(), 62, $this->rgb($restaurant->primary_color));
        $pdf->text(36, 27, $restaurant->commercial_name, 15, true, [1, 1, 1]);
        $pdf->text(36, 47, __('reports.consumptions.title').' · '.$date->format('d/m/Y'), 9, false, [1, 1, 1]);
        $pdf->text($pdf->width() - 210, 30, 'Leo Systems · leo-systems-py.com', 8, false, [1, 1, 1]);

        $gap = 10;
        $width = ($pdf->width() - 72 - $gap * 2) / 3;
        $kpis = [
            [__('reports.consumptions.consumptions_count'), (string) $data['consumptions_count']],
            [__('reports.consumptions.items_count'), Quantity::format($data['items_count'])],
            [__('reports.consumptions.day_total'), $this->dayTotalLabel($data, $restaurant)],
        ];

        foreach ($kpis as $index => [$label, $value]) {
            $x = 36 + $index * ($width + $gap);
            $pdf->rect($x, 78, $width, 46, [0.98, 0.97, 0.95]);
            $pdf->text($x + 10, 96, mb_strtoupper($label), 7, true, [0.45, 0.44, 0.42]);
            $pdf->text($x + 10, 115, $value, mb_strlen($value) > 18 ? 9 : 12, true);
        }

        $this->tableHeader($pdf, 140);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function dayTotalLabel(array $data, RestaurantProfile $restaurant): string
    {
        if ($data['totals'] === []) {
            return $restaurant->base_currency->format('0');
        }

        return implode(' · ', array_map(
            fn (array $row): string => $row['currency']->format($row['total']),
            $data['totals'],
        ));
    }

    private function continuationHeader(PdfDocument $pdf, RestaurantProfile $restaurant, Carbon $date, int $page): void
    {
        $pdf->rect(0, 0, $pdf->width(), 36, $this->rgb($restaurant->primary_color));
        $pdf->text(
            36,
            23,
            __('reports.consumptions.title').' · '.$date->format('d/m/Y').' · '.__('reports.consumptions.page').' '.$page,
            9,
            true,
            [1, 1, 1],
        );
        $this->tableHeader($pdf, 44);
    }

    private function tableHeader(PdfDocument $pdf, float $y): void
    {
        $pdf->rect(36, $y, $pdf->width() - 72, 18, [0.92, 0.91, 0.88]);
        $pdf->text(40, $y + 12, mb_strtoupper(__('reports.consumptions.product')), 7, true, [0.35, 0.34, 0.32]);
        $pdf->text(470, $y + 12, mb_strtoupper(__('reports.consumptions.quantity')), 7, true, [0.35, 0.34, 0.32]);
        $pdf->text(530, $y + 12, mb_strtoupper(__('reports.consumptions.unit_price')), 7, true, [0.35, 0.34, 0.32]);
        $pdf->text(630, $y + 12, mb_strtoupper(__('reports.consumptions.line_total')), 7, true, [0.35, 0.34, 0.32]);
        $pdf->text(730, $y + 12, mb_strtoupper(__('reports.consumptions.item_status')), 7, true, [0.35, 0.34, 0.32]);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function consumptionHeader(PdfDocument $pdf, array $row, float $y): void
    {
        $pdf->rect(36, $y, $pdf->width() - 72, 18, [0.96, 0.94, 0.90]);
        $pdf->text(40, $y + 12, $row['label'], 9, true);
        $pdf->text(
            250,
            $y + 12,
            __('reports.consumptions.order').' #'.$row['order']->id.' · '.$row['created_at']->format('H:i'),
            8,
            false,
            [0.35, 0.34, 0.32],
        );
        $pdf->text(
            430,
            $y + 12,
            __('reports.consumptions.waiter').': '.($row['waiter'] ?? '—'),
            8,
            false,
            [0.35, 0.34, 0.32],
        );
        $this->rightText(
            $pdf,
            $pdf->width() - 40,
            $y + 12,
            $row['order']->currency->format($row['total']),
            9,
            true,
        );
    }

    private function itemLine(PdfDocument $pdf, OrderItem $item, float $y): void
    {
        $name = Quantity::format($item->quantity).' × '.$item->product_name;

        if ($item->menu_code) {
            $name = '['.$item->menu_code.'] '.$name;
        }

        $pdf->text(40, $y + 11, mb_strimwidth($name, 0, 70, '…', 'UTF-8'), 8);
        $pdf->text(470, $y + 11, Quantity::format($item->quantity), 8);
        $pdf->text(530, $y + 11, $item->currency->format($item->unit_price), 8);
        $pdf->text(630, $y + 11, $item->currency->format($item->lineTotal()), 8, true);
        $pdf->text(730, $y + 11, $item->status->label(), 8);
    }

    private function pageFooter(PdfDocument $pdf, int $page): void
    {
        $y = $pdf->height() - 20;
        $pdf->line(36, $y - 8, $pdf->width() - 36, $y - 8);
        $pdf->text(36, $y, 'Leo Restaurant · '.now()->translatedFormat('d/m/Y H:i'), 7, false, [0.45, 0.44, 0.42]);
        $this->rightText(
            $pdf,
            $pdf->width() - 36,
            $y,
            __('reports.consumptions.page').' '.$page,
            7,
            false,
            [0.45, 0.44, 0.42],
        );
    }

    private function rightText(
        PdfDocument $pdf,
        float $rightX,
        float $y,
        string $text,
        float $size = 9,
        bool $bold = false,
        array $rgb = [0.15, 0.13, 0.11],
    ): void {
        $width = mb_strlen($text) * $size * 0.52;
        $pdf->text(max(36, $rightX - $width), $y, $text, $size, $bold, $rgb);
    }

    /**
     * @return array{0: float, 1: float, 2: float}
     */
    private function rgb(?string $hex): array
    {
        $hex = ltrim((string) $hex, '#');

        if (strlen($hex) !== 6) {
            return [0.722, 0.227, 0.176];
        }

        return [
            hexdec(substr($hex, 0, 2)) / 255,
            hexdec(substr($hex, 2, 2)) / 255,
            hexdec(substr($hex, 4, 2)) / 255,
        ];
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
