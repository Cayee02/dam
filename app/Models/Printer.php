<?php

namespace App\Models;

use App\Enums\PrinterDriver;
use App\Enums\PrinterKind;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'kind',
    'driver',
    'host',
    'port',
    'bridge_url',
    'bridge_token',
    'kitchen_station_id',
    'paper_size',
    'copies',
    'is_active',
    'created_by',
])]
class Printer extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'kind' => PrinterKind::class,
            'driver' => PrinterDriver::class,
            'port' => 'integer',
            'copies' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /** @return HasMany<PrintJob, $this> */
    public function jobs(): HasMany
    {
        return $this->hasMany(PrintJob::class);
    }

    /** @return BelongsTo<KitchenStation, $this> */
    public function station(): BelongsTo
    {
        return $this->belongsTo(KitchenStation::class);
    }

    public function endpoint(): string
    {
        if ($this->driver === PrinterDriver::Network) {
            return trim((string) $this->host).':'.$this->port;
        }

        return (string) $this->bridge_url;
    }
}
