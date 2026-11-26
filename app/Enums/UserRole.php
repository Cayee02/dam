<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Manager = 'manager';
    case Cashier = 'cashier';
    case Waiter = 'waiter';
    case Kitchen = 'kitchen';

    public function label(): string
    {
        return __('roles.'.$this->value);
    }

    public function description(): string
    {
        return __('roles.descriptions.'.$this->value);
    }

    public function badgeClass(): string
    {
        return 'lr-badge--'.$this->value;
    }

    public function isAdmin(): bool
    {
        return $this === self::Admin;
    }

    public function isManagerOrAdmin(): bool
    {
        return in_array($this, [self::Admin, self::Manager], true);
    }

    public function canAccessPanel(): bool
    {
        return true;
    }

    public function canManageSettings(): bool
    {
        return $this === self::Admin;
    }

    public function canManageUsers(): bool
    {
        return $this === self::Admin;
    }

    public function canViewAudit(): bool
    {
        return $this->isManagerOrAdmin();
    }

    public function canOperatePos(): bool
    {
        return in_array($this, [self::Admin, self::Manager, self::Cashier, self::Waiter], true);
    }

    public function canCharge(): bool
    {
        return in_array($this, [self::Admin, self::Manager, self::Cashier], true);
    }

    public function canViewKitchen(): bool
    {
        return in_array($this, [self::Admin, self::Manager, self::Kitchen, self::Waiter], true);
    }

    public function canManageKitchen(): bool
    {
        return in_array($this, [self::Admin, self::Manager, self::Kitchen], true);
    }

    public function canCancelItem(): bool
    {
        return in_array($this, [self::Admin, self::Manager, self::Waiter], true);
    }

    public function canCancelSentItem(): bool
    {
        return in_array($this, [self::Admin, self::Manager], true);
    }

    public function canRefund(): bool
    {
        return in_array($this, [self::Admin, self::Manager, self::Cashier], true);
    }

    public function canViewReports(): bool
    {
        return in_array($this, [self::Admin, self::Manager], true);
    }

    public function canViewCashReport(): bool
    {
        return in_array($this, [self::Admin, self::Manager, self::Cashier], true);
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $role) => [$role->value => $role->label()])
            ->all();
    }
}
