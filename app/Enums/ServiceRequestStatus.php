<?php

namespace App\Enums;

enum ServiceRequestStatus: string
{
    case Pending = 'pending';
    case Attended = 'attended';
    case Finished = 'finished';

    public function label(): string
    {
        return __('service_requests.status.'.$this->value);
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'lr-badge--danger',
            self::Attended => 'lr-badge--manager',
            self::Finished => 'lr-badge--active',
        };
    }
}
