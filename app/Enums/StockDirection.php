<?php

namespace App\Enums;

enum StockDirection: string
{
    case In = 'in';
    case Out = 'out';

    public function label(): string
    {
        return __('inventory.direction.'.$this->value);
    }

    public function icon(): string
    {
        return $this === self::In ? 'bi-arrow-down-left' : 'bi-arrow-up-right';
    }
}
