<?php

namespace App\Enums;

enum TableQrStatus: string
{
    case Active = 'active';
    case Revoked = 'revoked';

    public function label(): string
    {
        return __('smart_dining.qr.status.'.$this->value);
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Active => 'lr-badge--active',
            self::Revoked => 'lr-badge--inactive',
        };
    }
}
