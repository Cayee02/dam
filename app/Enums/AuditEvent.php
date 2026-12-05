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
    case TableOpened = 'dining.table_opened';
    case TableClosed = 'dining.table_closed';
    case TableTransferred = 'dining.table_transferred';
    case TableMerged = 'dining.table_merged';
    case BillRequested = 'dining.bill_requested';
    case BillRequestCancelled = 'dining.bill_request_cancelled';
    case OrderItemAdded = 'order.item_added';
    case OrderItemRemoved = 'order.item_removed';
    case KitchenTicketCreated = 'kitchen.ticket_created';
    case KitchenTicketStatusChanged = 'kitchen.ticket_status_changed';
    case KitchenTicketReprinted = 'kitchen.ticket_reprinted';
    case KitchenPrintConfirmed = 'kitchen.print_confirmed';
    case KitchenPrintFailed = 'kitchen.print_failed';
    case CashSessionOpened = 'cash.session_opened';
    case CashSessionClosed = 'cash.session_closed';
    case PaymentConfirmed = 'cash.payment_confirmed';
    case PrecheckCreated = 'cash.precheck_created';
    case PrecheckReprinted = 'cash.precheck_reprinted';
    case SplitApplied = 'cash.split_applied';
    case DiscountApplied = 'cash.discount_applied';
    case DiscountRemoved = 'cash.discount_removed';
    case ItemCancelled = 'order.item_cancelled';
    case ItemReturned = 'order.item_returned';
    case RefundCompleted = 'refund.completed';
    case StockAdjusted = 'inventory.adjusted';
    case ServiceRequestCreated = 'service_request.created';
    case ServiceRequestAttended = 'service_request.attended';
    case ServiceRequestFinished = 'service_request.finished';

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
