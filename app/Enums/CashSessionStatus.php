<?php

namespace App\Enums;

enum CashSessionStatus: string
{
    case Open = 'open';
    case Closed = 'closed';

    public function label(): string
    {
        return __('cash.session_status.'.$this->value);
    }

    public function badgeClass(): string
    {
        return $this === self::Open ? 'lr-badge--active' : 'lr-badge--inactive';
    }
}
