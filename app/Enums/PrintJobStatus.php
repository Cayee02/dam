<?php

namespace App\Enums;

enum PrintJobStatus: string
{
    case Pending = 'pending';
    case Sending = 'sending';
    case Printed = 'printed';
    case Failed = 'failed';

    public function label(): string
    {
        return __('printers.job_'.$this->value);
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending, self::Sending => 'lr-badge--manager',
            self::Printed => 'lr-badge--active',
            self::Failed => 'lr-badge--danger',
        };
    }
}
