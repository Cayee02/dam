<?php

namespace App\Enums;

enum PrinterKind: string
{
    case Cash = 'cash';
    case Kitchen = 'kitchen';

    public function label(): string
    {
        return __('printers.kind_'.$this->value);
    }
}
