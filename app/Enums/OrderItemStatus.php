<?php

namespace App\Enums;

enum OrderItemStatus: string
{
    case Draft = 'draft';
    case Sent = 'sent';
    case Preparing = 'preparing';
    case Ready = 'ready';
    case Served = 'served';
    case Cancelled = 'cancelled';
    case Returned = 'returned';

    public function label(): string
    {
        return __('pos.item_status.'.$this->value);
    }

    public function isDraft(): bool
    {
        return $this === self::Draft;
    }

    public function isCancelled(): bool
    {
        return in_array($this, [self::Cancelled, self::Returned], true);
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Draft => 'lr-badge--waiter',
            self::Sent, self::Preparing => 'lr-badge--cashier',
            self::Ready, self::Served => 'lr-badge--active',
            default => 'lr-badge--inactive',
        };
    }
}
