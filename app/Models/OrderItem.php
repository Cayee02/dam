<?php

namespace App\Models;

use App\Enums\Currency;
use App\Enums\OrderItemStatus;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'order_id',
    'product_id',
    'product_name',
    'menu_code',
    'product_description',
    'quantity',
    'unit_price',
    'currency',
    'observation',
    'assigned_to',
    'status',
    'cancelled_at',
    'cancelled_by',
    'cancellation_reason',
    'returned_at',
    'returned_by',
    'added_by',
    'added_at',
])]
class OrderItem extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:4',
            'unit_price' => 'decimal:4',
            'currency' => Currency::class,
            'status' => OrderItemStatus::class,
            'assigned_to' => 'integer',
            'cancelled_at' => 'datetime',
            'returned_at' => 'datetime',
            'added_at' => 'datetime',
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
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function addedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'added_by');
    }

    /**
     * @return HasMany<OrderItemModifier, $this>
     */
    public function modifiers(): HasMany
    {
        return $this->hasMany(OrderItemModifier::class);
    }

    public function lineTotal(): string
    {
        $total = BigDecimal::of($this->quantity)->multipliedBy($this->unit_price);

        foreach ($this->modifiers as $modifier) {
            $total = $total->plus($modifier->price_adjustment);
        }

        return $total->toScale(4, RoundingMode::HalfUp)->__toString();
    }

    public function formattedTotal(?string $locale = null): string
    {
        return $this->currency->format($this->lineTotal(), $locale);
    }
}
