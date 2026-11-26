<?php

namespace App\Models;

use App\Enums\Currency;
use App\Enums\OrderStatus;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['table_session_id', 'status', 'currency', 'created_by'])]
class Order extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'currency' => Currency::class,
        ];
    }

    /**
     * @return BelongsTo<TableSession, $this>
     */
    public function session(): BelongsTo
    {
        return $this->belongsTo(TableSession::class, 'table_session_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * @return HasMany<KitchenTicket, $this>
     */
    public function kitchenTickets(): HasMany
    {
        return $this->hasMany(KitchenTicket::class);
    }

    public function total(): string
    {
        $total = BigDecimal::zero();

        foreach ($this->items as $item) {
            if (! $item->status->isCancelled()) {
                $total = $total->plus($item->lineTotal());
            }
        }

        return $total->toScale(4, RoundingMode::HalfUp)->__toString();
    }

    public function formattedTotal(?string $locale = null): string
    {
        return $this->currency->format($this->total(), $locale);
    }
}
