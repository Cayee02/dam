<?php

namespace App\Enums;

enum PrintStatus: string
{
    case Pending = 'pending';
    case Printed = 'printed';
    case Failed = 'failed';

    public function label(): string
    {
        return __('kitchen.print_status.'.$this->value);
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'lr-badge--manager',
            self::Printed => 'lr-badge--active',
            self::Failed => 'lr-badge--inactive',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Pending => 'bi-clock',
            self::Printed => 'bi-printer-check',
            self::Failed => 'bi-printer-x',
        };
    }
}
