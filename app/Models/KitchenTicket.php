<?php

namespace App\Models;

use App\Enums\KitchenTicketStatus;
use App\Enums\PrintStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'order_id',
    'kitchen_station_id',
    'code',
    'status',
    'print_status',
    'print_error',
    'reprint_count',
    'printed_at',
    'sent_at',
    'created_by',
])]
class KitchenTicket extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => KitchenTicketStatus::class,
            'print_status' => PrintStatus::class,
            'reprint_count' => 'integer',
            'printed_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<KitchenStation, $this>
     */
    public function station(): BelongsTo
    {
        return $this->belongsTo(KitchenStation::class, 'kitchen_station_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<KitchenTicketItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(KitchenTicketItem::class);
    }

    public function isNew(): bool
    {
        return $this->status === KitchenTicketStatus::Pending
            && $this->sent_at->diffInSeconds(now()) <= 60;
    }
}
