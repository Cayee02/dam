<?php

namespace App\Enums;

enum DiningTableStatus: string
{
    case Free = 'free';
    case Occupied = 'occupied';
    case BillRequested = 'bill_requested';
    case Inactive = 'inactive';

    public function label(): string
    {
        return __('dining.table_status.'.$this->value);
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Free => 'lr-badge--active',
            self::Occupied => 'lr-badge--cashier',
            self::BillRequested => 'lr-badge--manager',
            self::Inactive => 'lr-badge--inactive',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Free => 'bi-check2-circle',
            self::Occupied => 'bi-person-fill',
            self::BillRequested => 'bi-receipt',
            self::Inactive => 'bi-x-circle',
        };
    }
}
