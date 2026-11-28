<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'table_qr_code_id',
    'visitor_token',
    'locale',
    'started_at',
    'last_seen_at',
])]
class CustomerSession extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<TableQrCode, $this> */
    public function qr(): BelongsTo
    {
        return $this->belongsTo(TableQrCode::class, 'table_qr_code_id');
    }
}
