<?php

namespace App\Enums;

enum KitchenTicketStatus: string
{
    case Pending = 'pending';
    case Preparing = 'preparing';
    case Ready = 'ready';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return __('kitchen.ticket_status.'.$this->value);
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'lr-badge--manager',
            self::Preparing => 'lr-badge--cashier',
            self::Ready => 'lr-badge--active',
            self::Delivered => 'lr-badge--waiter',
            self::Cancelled => 'lr-badge--inactive',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Pending => 'bi-hourglass-split',
            self::Preparing => 'bi-fire',
            self::Ready => 'bi-check2-circle',
            self::Delivered => 'bi-check-all',
            self::Cancelled => 'bi-x-circle',
        };
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Delivered, self::Cancelled], true);
    }
}
