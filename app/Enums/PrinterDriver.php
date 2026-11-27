<?php

namespace App\Enums;

enum PrinterDriver: string
{
    case Browser = 'browser';
    case Network = 'network';
    case Bridge = 'bridge';

    public function label(): string
    {
        return __('printers.driver_'.$this->value);
    }
}
