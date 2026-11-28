<?php

namespace App\Models;

use App\Enums\DiningTableStatus;
use App\Enums\TableQrStatus;
use App\Enums\TableSessionStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['dining_area_id', 'name', 'capacity', 'sort_order', 'is_active'])]
class DiningTable extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'dining_area_id' => 'integer',
            'capacity' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<DiningArea, $this>
     */
    public function area(): BelongsTo
    {
        return $this->belongsTo(DiningArea::class, 'dining_area_id');
    }

    /**
     * @return HasMany<TableSession, $this>
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(TableSession::class);
    }

    /**
     * @return HasOne<TableSession, $this>
     */
    public function activeSession(): HasOne
    {
        return $this->hasOne(TableSession::class)
            ->whereIn('status', [TableSessionStatus::Open->value, TableSessionStatus::BillRequested->value])
            ->latest('opened_at');
    }

    /** @return HasOne<TableQrCode, $this> */
    public function activeQr(): HasOne
    {
        return $this->hasOne(TableQrCode::class)
            ->where('status', TableQrStatus::Active)
            ->latest();
    }

    public function status(): DiningTableStatus
    {
        if (! $this->is_active) {
            return DiningTableStatus::Inactive;
        }

        $session = $this->activeSession;

        if (! $session) {
            return DiningTableStatus::Free;
        }

        return $session->status === TableSessionStatus::BillRequested
            ? DiningTableStatus::BillRequested
            : DiningTableStatus::Occupied;
    }
}
