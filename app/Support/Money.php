<?php

namespace App\Support;

use App\Enums\Currency;
use App\Models\RestaurantProfile;

class Money
{
    /**
     * Formatea importes usando la moneda base del restaurante si no se indica otra.
     */
    public static function format(string|int|null $amount, ?Currency $currency = null, ?string $locale = null): string
    {
        return ($currency ?? RestaurantProfile::current()->base_currency)
            ->format((string) ($amount ?? '0'), $locale);
    }
}
