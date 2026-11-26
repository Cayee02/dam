<?php

namespace App\Services;

use App\Enums\AuditEvent;
use App\Enums\OrderEventType;
use App\Enums\OrderItemStatus;
use App\Models\OrderItem;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CancellationService
{
    public function cancel(OrderItem $item, string $reason, User $user): OrderItem
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw new RuntimeException(__('refunds.reason_required'));
        }

        if ($item->status->isCancelled()) {
            throw new RuntimeException(__('refunds.already_cancelled'));
        }

        if (! $user->role->canCancelItem()) {
            throw new RuntimeException(__('refunds.refund_not_allowed'));
        }

        $wasSent = $item->status !== OrderItemStatus::Draft;

        if ($wasSent && ! $user->role->canCancelSentItem()) {
            throw new RuntimeException(__('refunds.refund_not_allowed'));
        }

        $order = $item->order;

        if (BigDecimal::of($order->paid())->compareTo(BigDecimal::zero()) > 0) {
            throw new RuntimeException(__('refunds.cannot_cancel_paid'));
        }

        DB::transaction(function () use ($item, $order, $reason, $user, $wasSent): void {
            $item->update([
                'status' => OrderItemStatus::Cancelled,
                'cancelled_at' => now(),
                'cancelled_by' => $user->id,
                'cancellation_reason' => $reason,
            ]);

            app(OrderEventService::class)->log(
                $order,
                OrderEventType::ItemCancelled,
                $user,
                $item,
                $reason,
            );

            app(AuditLogger::class)->log(
                AuditEvent::ItemCancelled,
                $item,
                actor: $user,
                description: 'Order item cancelled: '.$item->product_name.' ('.$reason.')',
            );

            if ($wasSent) {
                app(InventoryService::class)->registerReturn($item->refresh(), $user);
            }
        });

        return $item->refresh();
    }
}
