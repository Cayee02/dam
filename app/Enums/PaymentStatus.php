<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Failed = 'failed';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';
    case PartiallyRefunded = 'partially_refunded';

    public function label(): string
    {
        return __('cash.payment_status.'.$this->value);
    }

    public function countsTowardsBalance(): bool
    {
        return in_array($this, [self::Confirmed, self::PartiallyRefunded], true);
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Confirmed => 'lr-badge--active',
            self::Pending => 'lr-badge--manager',
            self::PartiallyRefunded => 'lr-badge--cashier',
            default => 'lr-badge--inactive',
        };
    }
}
