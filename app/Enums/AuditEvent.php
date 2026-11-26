<?php

namespace App\Enums;

enum AuditEvent: string
{
    case AuthLogin = 'auth.login';
    case AuthLogout = 'auth.logout';
    case AuthFailed = 'auth.failed';
    case PasswordResetRequested = 'auth.password_reset_requested';
    case PasswordResetCompleted = 'auth.password_reset_completed';
    case PasswordChanged = 'auth.password_changed';
    case SettingsUpdated = 'settings.updated';
    case UserCreated = 'user.created';
    case UserUpdated = 'user.updated';
    case UserActivated = 'user.activated';
    case UserDeactivated = 'user.deactivated';
    case UserPasswordReset = 'user.password_reset';
    case CatalogChanged = 'catalog.changed';

    public function label(): string
    {
        return __('audit.events.'.$this->value);
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::AuthFailed, self::UserDeactivated => 'lr-badge--inactive',
            self::AuthLogin, self::UserActivated, self::PasswordResetCompleted => 'lr-badge--active',
            self::SettingsUpdated, self::UserUpdated, self::UserPasswordReset, self::PasswordChanged => 'lr-badge--cashier',
            default => 'lr-badge--waiter',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $event) => [$event->value => $event->label()])
            ->all();
    }
}
