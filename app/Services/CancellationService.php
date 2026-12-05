<?php

namespace App\Services;

use App\Enums\AuditEvent;
use App\Enums\OrderEventType;
use App\Enums\OrderItemStatus;
use App\Enums\PrinterKind;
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
            $reason = __('pos.cancel_default_reason');
        }

        if (! $user->role->canCancelItem()) {
            throw new RuntimeException(__('refunds.refund_not_allowed'));
        }

        $wasSent = DB::transaction(function () use ($item, $reason, $user): bool {
            // Bloquea la línea para que dos cancelaciones simultáneas (doble
            // toque, reintento) no devuelvan el mismo stock dos veces.
            $lockedItem = OrderItem::query()->whereKey($item->id)->lockForUpdate()->firstOrFail();

            if ($lockedItem->status->isCancelled()) {
                throw new RuntimeException(__('refunds.already_cancelled'));
            }

            $wasSent = $lockedItem->status !== OrderItemStatus::Draft;

            if ($wasSent && ! $user->role->canCancelSentItem()) {
                throw new RuntimeException(__('refunds.refund_not_allowed'));
            }

            $order = $lockedItem->order;

            if (BigDecimal::of($order->paid())->compareTo(BigDecimal::zero()) > 0) {
                throw new RuntimeException(__('refunds.cannot_cancel_paid'));
            }

            $lockedItem->update([
                'status' => OrderItemStatus::Cancelled,
                'cancelled_at' => now(),
                'cancelled_by' => $user->id,
                'cancellation_reason' => $reason,
            ]);

            app(OrderEventService::class)->log(
                $order,
                OrderEventType::ItemCancelled,
                $user,
                $lockedItem,
                $reason,
            );

            app(AuditLogger::class)->log(
                AuditEvent::ItemCancelled,
                $lockedItem,
                actor: $user,
                description: 'Order item cancelled: '.$lockedItem->product_name.' ('.$reason.')',
            );

            if ($wasSent) {
                app(InventoryService::class)->registerReturn($lockedItem->refresh(), $user);
            }

            return $wasSent;
        });

        if ($wasSent) {
            // Se avisa a cocina sin borrar la línea: queda anulada y auditada.
            app(PrintService::class)->enqueue(
                'kitchen_cancel',
                $item->id,
                [
                    'code' => app(PrintTextService::class)->product($item),
                    'menu_code' => $item->menu_code,
                    'table' => $item->order?->session?->table?->name,
                    'time' => now()->translatedFormat('d/m H:i'),
                    'reason' => $reason,
                    'items' => [[
                        'quantity' => $item->quantity,
                        'menu_code' => $item->menu_code,
                        'name' => app(PrintTextService::class)->product($item),
                        'note' => __('refunds.cancelled').': '.$reason,
                    ]],
                ],
                PrinterKind::Kitchen,
                $item->product?->kitchen_station_id,
            );
        }

        return $item->refresh();
    }
}
