<?php

namespace App\Enums;

enum DigitalOrderStatus: string
{
    case PendingConfirmation = 'pending_confirmation';
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return __('smart_dining.digital_status.'.$this->value);
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::PendingConfirmation => 'lr-badge--manager',
            self::Confirmed => 'lr-badge--active',
            self::Cancelled => 'lr-badge--inactive',
        };
    }
}
