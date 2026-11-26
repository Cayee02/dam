<?php

namespace App\Enums;

enum SplitMode: string
{
    case None = 'none';
    case Occupant = 'occupant';
    case Product = 'product';
    case Manual = 'manual';

    public function label(): string
    {
        return __('cash.split_modes.'.$this->value);
    }

    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $mode) => [$mode->value => $mode->label()])
            ->all();
    }
}
