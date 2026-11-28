<?php

namespace App\Models;

use App\Enums\Currency;
use App\Enums\DigitalOrderStatus;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\RefundStatus;
use App\Enums\SplitMode;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

#[Fillable(['table_session_id', 'status', 'source', 'digital_status', 'digital_reference', 'currency', 'split_mode', 'created_by'])]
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
            'source' => OrderSource::class,
            'digital_status' => DigitalOrderStatus::class,
            'currency' => Currency::class,
            'split_mode' => SplitMode::class,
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

    public function paid(): string
    {
        $paid = BigDecimal::zero();

        foreach ($this->payments as $payment) {
            if ($payment->status->countsTowardsBalance()) {
                $paid = $paid->plus($payment->amount_base);

                foreach ($payment->refunds as $refund) {
                    if ($refund->status === RefundStatus::Completed) {
                        $paid = $paid->minus($refund->amount);
                    }
                }
            }
        }

        return $paid->toScale(4, RoundingMode::HalfUp)->__toString();
    }

    public function balance(): string
    {
        return BigDecimal::of($this->total())
            ->minus($this->paid())
            ->toScale(4, RoundingMode::HalfUp)
            ->__toString();
    }

    public function formattedPaid(?string $locale = null): string
    {
        return $this->currency->format($this->paid(), $locale);
    }

    public function formattedBalance(?string $locale = null): string
    {
        return $this->currency->format($this->balance(), $locale);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * @return HasMany<Precheck, $this>
     */
    public function prechecks(): HasMany
    {
        return $this->hasMany(Precheck::class);
    }

    /**
     * @return HasMany<OrderSplit, $this>
     */
    public function splits(): HasMany
    {
        return $this->hasMany(OrderSplit::class);
    }

    /**
     * @return HasMany<OrderEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(OrderEvent::class);
    }

    /**
     * @return HasMany<Refund, $this>
     */
    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    /**
     * @return Collection<int, OrderItem>
     */
    public function activeItems(): Collection
    {
        return $this->items->reject(fn (OrderItem $item) => $item->status->isCancelled())->values();
    }
}
