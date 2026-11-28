<?php

namespace App\Services;

use App\Enums\AuditEvent;
use App\Enums\TableQrStatus;
use App\Models\DiningTable;
use App\Models\RestaurantProfile;
use App\Models\TableQrCode;
use App\Models\User;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TableQrService
{
    public function generate(DiningTable $table, ?User $user = null): TableQrCode
    {
        return DB::transaction(function () use ($table, $user): TableQrCode {
            TableQrCode::query()
                ->where('dining_table_id', $table->id)
                ->where('status', TableQrStatus::Active)
                ->update([
                    'status' => TableQrStatus::Revoked,
                    'revoked_at' => now(),
                    'revoked_by' => $user?->id,
                ]);

            $qr = TableQrCode::query()->create([
                'dining_table_id' => $table->id,
                'token' => Str::random(48),
                'status' => TableQrStatus::Active,
                'created_by' => $user?->id,
            ]);

            app(AuditLogger::class)->log(
                AuditEvent::CatalogChanged,
                $qr,
                [],
                ['table' => $table->name, 'token' => $qr->token],
                description: 'Table QR generated: '.$table->name,
                actor: $user,
            );

            return $qr;
        });
    }

    public function generateAll(?User $user = null): int
    {
        $count = 0;

        foreach (DiningTable::query()->where('is_active', true)->orderBy('name')->get() as $table) {
            $this->generate($table, $user);
            $count++;
        }

        return $count;
    }

    public function revoke(TableQrCode $qr, ?User $user = null): void
    {
        if ($qr->status === TableQrStatus::Revoked) {
            return;
        }

        $qr->update([
            'status' => TableQrStatus::Revoked,
            'revoked_at' => now(),
            'revoked_by' => $user?->id,
        ]);

        app(AuditLogger::class)->log(
            AuditEvent::CatalogChanged,
            $qr,
            ['status' => TableQrStatus::Active->value],
            ['status' => TableQrStatus::Revoked->value],
            description: 'Table QR revoked: '.$qr->table?->name,
            actor: $user,
        );
    }

    public function recordScan(TableQrCode $qr): void
    {
        $qr->increment('scans_count', 1, ['last_scanned_at' => now()]);
    }

    public function png(TableQrCode $qr): string
    {
        $restaurant = RestaurantProfile::current();
        $logo = $restaurant->logo_path && is_file(public_path('storage/'.$restaurant->logo_path))
            ? public_path('storage/'.$restaurant->logo_path)
            : null;

        $builder = new Builder(
            writer: new PngWriter,
            data: $qr->url(),
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: 520,
            margin: 16,
            roundBlockSizeMode: RoundBlockSizeMode::Margin,
            logoPath: $logo ?? '',
            logoResizeToWidth: 90,
            logoPunchoutBackground: true,
            labelText: $restaurant->commercial_name.' · '.$qr->table?->name,
        );

        $result = $builder->build();

        return $result->getString();
    }

    /**
     * @param  Collection<int, TableQrCode>  $codes
     */
    public function pdf(Collection $codes): string
    {
        $pdf = new Export\PdfDocument(false);
        $margin = 36;
        $cellWidth = 250;
        $cellHeight = 250;
        $perRow = 2;
        $y = 60;

        $pdf->rect(0, 0, $pdf->width(), 52, [0.722, 0.227, 0.176]);
        $pdf->text($margin, 28, __('smart_dining.qr.sheet_title'), 15, true, [1, 1, 1]);
        $pdf->text($margin, 44, RestaurantProfile::current()->commercial_name, 9, false, [1, 1, 1]);

        $tempFiles = [];
        $index = 0;
        foreach ($codes as $code) {
            $path = tempnam(sys_get_temp_dir(), 'qr-').'.png';
            $tempFiles[] = $path;
            file_put_contents($path, $this->png($code));

            $x = $margin + ($index % $perRow) * ($cellWidth + 20);
            $rowY = $y + intdiv($index, $perRow) * ($cellHeight + 10);

            if ($rowY + $cellHeight > $pdf->height() - 40) {
                $pdf->newPage();
                $y = 36;
                $rowY = $y + intdiv($index, $perRow) * ($cellHeight + 10);
            }

            $pdf->rect($x, $rowY, $cellWidth, $cellHeight, [0.98, 0.97, 0.95]);
            $pdf->image($x + 25, $rowY + 20, 200, $path);
            $pdf->text($x + 60, $rowY + 235, $code->table?->name ?? '', 12, true);
            $index++;
        }

        $path = tempnam(sys_get_temp_dir(), 'qr-sheet-').'.pdf';

        try {
            $pdf->save($path);

            return (string) file_get_contents($path);
        } finally {
            @unlink($path);

            foreach ($tempFiles as $tempFile) {
                @unlink($tempFile);
            }
        }
    }
}
