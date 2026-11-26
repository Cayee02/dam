<?php

namespace App\Models;

use App\Enums\Currency;
use App\Enums\PaymentStatus;
use App\Enums\RefundStatus;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'order_id',
    'payment_method_id',
    'cash_session_id',
    'amount',
    'currency',
    'exchange_rate',
    'amount_base',
    'reference',
    'received_amount',
    'change_amount',
    'guest_number',
    'status',
    'idempotency_key',
    'created_by',
    'confirmed_at',
])]
class Payment extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'currency' => Currency::class,
            'status' => PaymentStatus::class,
            'amount' => 'decimal:4',
            'exchange_rate' => 'decimal:8',
            'amount_base' => 'decimal:4',
            'received_amount' => 'decimal:4',
            'change_amount' => 'decimal:4',
            'confirmed_at' => 'datetime',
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
     * @return BelongsTo<PaymentMethod, $this>
     */
    public function method(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }

    /**
     * @return BelongsTo<CashSession, $this>
     */
    public function cashSession(): BelongsTo
    {
        return $this->belongsTo(CashSession::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<Refund, $this>
     */
    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function refunded(): string
    {
        $total = BigDecimal::zero();

        foreach ($this->refunds as $refund) {
            if ($refund->status === RefundStatus::Completed) {
                $total = $total->plus($refund->amount);
            }
        }

        return $total->toScale(4, RoundingMode::HalfUp)->__toString();
    }
}
