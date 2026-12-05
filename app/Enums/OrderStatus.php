<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Open = 'open';
    case Paid = 'paid';
    case Closed = 'closed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return __('pos.order_status.'.$this->value);
    }

    public function isOpen(): bool
    {
        return $this === self::Open;
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Open => 'lr-badge--cashier',
            self::Paid => 'lr-badge--active',
            self::Closed => 'lr-badge--waiter',
            self::Cancelled => 'lr-badge--inactive',
        };
    }
}
