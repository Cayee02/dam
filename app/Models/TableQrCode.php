<?php

namespace App\Models;

use App\Enums\TableQrStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'dining_table_id',
    'token',
    'status',
    'scans_count',
    'last_scanned_at',
    'revoked_at',
    'revoked_by',
    'created_by',
])]
class TableQrCode extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => TableQrStatus::class,
            'scans_count' => 'integer',
            'last_scanned_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<DiningTable, $this> */
    public function table(): BelongsTo
    {
        return $this->belongsTo(DiningTable::class, 'dining_table_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function url(): string
    {
        return route('portal.table', ['token' => $this->token]);
    }
}
