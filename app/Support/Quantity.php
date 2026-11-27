<?php

namespace App\Support;

use Brick\Math\BigDecimal;

class Quantity
{
    /**
     * Muestra cantidades sin ceros decimales sobrantes: 1.0000 → 1, 2.5000 → 2.5.
     * No convierte a float: el valor se recorta como texto decimal exacto.
     */
    public static function format(string|int|float|BigDecimal|null $value): string
    {
        if ($value === null || $value === '') {
            return '0';
        }

        $raw = $value instanceof BigDecimal ? $value->__toString() : (string) $value;

        if (! str_contains($raw, '.')) {
            return $raw;
        }

        return rtrim(rtrim($raw, '0'), '.') ?: '0';
    }
}
