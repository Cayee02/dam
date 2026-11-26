<?php

namespace App\Services;

use App\Enums\Currency;
use App\Models\ExchangeRate;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\Carbon;
use RuntimeException;

class CurrencyService
{
    /**
     * Devuelve cuántas unidades de $to equivale 1 unidad de $from.
     */
    public function rate(Currency $from, Currency $to, ?Carbon $at = null): string
    {
        if ($from === $to) {
            return '1';
        }

        $at = $at ?: now();

        $rate = ExchangeRate::query()
            ->where('from_currency', $from->value)
            ->where('to_currency', $to->value)
            ->whereDate('effective_at', '<=', $at)
            ->latest('effective_at')
            ->first();

        if ($rate) {
            return (string) $rate->rate;
        }

        $inverse = ExchangeRate::query()
            ->where('from_currency', $to->value)
            ->where('to_currency', $from->value)
            ->whereDate('effective_at', '<=', $at)
            ->latest('effective_at')
            ->first();

        if ($inverse) {
            return BigDecimal::one()
                ->dividedBy($inverse->rate, 12, RoundingMode::HalfUp)
                ->__toString();
        }

        throw new RuntimeException(__('exchange_rates.missing', [
            'from' => $from->value,
            'to' => $to->value,
        ]));
    }

    public function convert(
        string $amount,
        Currency $from,
        Currency $to,
        ?Carbon $at = null,
        int $scale = 4,
    ): string {
        return BigDecimal::of($amount)
            ->multipliedBy($this->rate($from, $to, $at))
            ->toScale($scale, RoundingMode::HalfUp)
            ->__toString();
    }
}
