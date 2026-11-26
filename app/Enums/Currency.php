<?php

namespace App\Enums;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

enum Currency: string
{
    case PYG = 'PYG';
    case USD = 'USD';
    case BRL = 'BRL';

    public function label(): string
    {
        return __('currencies.'.$this->value);
    }

    public function symbol(): string
    {
        return match ($this) {
            self::PYG => 'Gs.',
            self::USD => '$',
            self::BRL => 'R$',
        };
    }

    public function decimals(): int
    {
        return match ($this) {
            self::PYG => 0,
            self::USD, self::BRL => 2,
        };
    }

    public function isZeroDecimal(): bool
    {
        return $this->decimals() === 0;
    }

    /**
     * Formatea un importe decimal sin usar float.
     */
    public function format(string|int $amount, ?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();
        $rounded = BigDecimal::of($amount)->toScale($this->decimals(), RoundingMode::HALF_UP);
        $negative = $rounded->isNegative();
        $absolute = $rounded->abs()->__toString();

        [$integer, $fraction] = array_pad(explode('.', $absolute, 2), 2, '');
        $fraction = substr(str_pad($fraction, $this->decimals(), '0'), 0, $this->decimals());

        $spanish = str_starts_with($locale, 'es') || str_starts_with($locale, 'pt');
        $thousands = $spanish ? '.' : ',';
        $decimal = $spanish ? ',' : '.';

        $integer = preg_replace('/\B(?=(\d{3})+(?!\d))/', $thousands, $integer) ?? $integer;
        $number = $this->decimals() > 0 ? $integer.$decimal.$fraction : $integer;

        return ($negative ? '-' : '').$this->symbol().' '.$number;
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $currency) => [
                $currency->value => $currency->label().' ('.$currency->symbol().')',
            ])
            ->all();
    }
}
