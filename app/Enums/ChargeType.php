<?php

namespace App\Enums;

enum ChargeType: string
{
    case Fixed = 'fixed';
    case Percentage = 'percentage';

    public function label(): string
    {
        return __('cash.charge_type.'.$this->value);
    }
}
