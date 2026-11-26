<?php

namespace App\Enums;

enum TableSessionStatus: string
{
    case Open = 'open';
    case BillRequested = 'bill_requested';
    case Closed = 'closed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return __('dining.session_status.'.$this->value);
    }

    public function isActive(): bool
    {
        return in_array($this, [self::Open, self::BillRequested], true);
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Open => 'lr-badge--active',
            self::BillRequested => 'lr-badge--manager',
            self::Closed => 'lr-badge--waiter',
            self::Cancelled => 'lr-badge--inactive',
        };
    }
}
