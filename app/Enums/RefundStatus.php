<?php

namespace App\Enums;

enum RefundStatus: string
{
    case Requested = 'requested';
    case Approved = 'approved';
    case Completed = 'completed';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return __('refunds.status.'.$this->value);
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Completed => 'lr-badge--active',
            self::Rejected, self::Cancelled => 'lr-badge--inactive',
            default => 'lr-badge--manager',
        };
    }
}
