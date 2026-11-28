<?php

namespace App\Enums;

enum OrderSource: string
{
    case Pos = 'pos';
    case Digital = 'digital';

    public function label(): string
    {
        return __('smart_dining.source.'.$this->value);
    }
}
