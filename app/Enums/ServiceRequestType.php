<?php

namespace App\Enums;

enum ServiceRequestType: string
{
    case Waiter = 'waiter';
    case Bill = 'bill';
    case Assistance = 'assistance';

    public function label(): string
    {
        return __('service_requests.type.'.$this->value);
    }

    public function icon(): string
    {
        return match ($this) {
            self::Waiter => 'bi-person',
            self::Bill => 'bi-receipt',
            self::Assistance => 'bi-question-circle',
        };
    }
}
