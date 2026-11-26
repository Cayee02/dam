<?php

namespace App\Enums;

enum PaymentMethodType: string
{
    case Cash = 'cash';
    case Card = 'card';
    case Pix = 'pix';
    case Transfer = 'transfer';
    case Other = 'other';

    public function label(): string
    {
        return __('payment_methods.types.'.$this->value);
    }

    public function icon(): string
    {
        return match ($this) {
            self::Cash => 'bi-cash-coin',
            self::Card => 'bi-credit-card',
            self::Pix => 'bi-qr-code',
            self::Transfer => 'bi-bank',
            self::Other => 'bi-three-dots',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $type) => [$type->value => $type->label()])
            ->all();
    }
}
