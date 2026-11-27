<?php

namespace App\Models;

use App\Enums\PrintJobStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'printer_id',
    'type',
    'reference_id',
    'payload',
    'status',
    'attempts',
    'error',
    'printed_at',
    'created_by',
])]
class PrintJob extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'status' => PrintJobStatus::class,
            'attempts' => 'integer',
            'printed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Printer, $this> */
    public function printer(): BelongsTo
    {
        return $this->belongsTo(Printer::class);
    }
}
