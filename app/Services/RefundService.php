<?php

namespace App\Services;

use App\Enums\AuditEvent;
use App\Enums\OrderEventType;
use App\Enums\OrderItemStatus;
use App\Enums\PaymentStatus;
use App\Enums\RefundStatus;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\User;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class RefundService
{
    public function refundItem(OrderItem $item, string $reason, User $user): Refund
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw new RuntimeException(__('refunds.reason_required'));
        }

        if (! $user->role->canRefund()) {
            throw new RuntimeException(__('refunds.refund_not_allowed'));
        }

        if ($item->status->isCancelled()) {
            throw new RuntimeException(__('refunds.already_cancelled'));
        }

        $order = $item->order;
        $amount = BigDecimal::of($item->lineTotal())->toScale(4, RoundingMode::HalfUp);

        $candidateIds = $order->payments
            ->filter(fn (Payment $candidate) => in_array($candidate->status, [
                PaymentStatus::Confirmed,
                PaymentStatus::PartiallyRefunded,
            ], true))
            ->pluck('id');

        if ($candidateIds->isEmpty()) {
            throw new RuntimeException(__('refunds.no_payments'));
        }

        return DB::transaction(function () use ($item, $candidateIds, $order, $amount, $reason, $user): Refund {
            // Bloquea los pagos candidatos para que dos reembolsos simultáneos
            // sobre el mismo pago no superen el importe cobrado.
            $payment = Payment::query()
                ->whereIn('id', $candidateIds)
                ->lockForUpdate()
                ->get()
                ->first(function (Payment $candidate) use ($amount): bool {
                    $remaining = BigDecimal::of($candidate->amount_base)->minus($candidate->refunded());

                    return $remaining->compareTo($amount) >= 0;
                });

            if (! $payment) {
                throw new RuntimeException(__('refunds.no_payments'));
            }

            $refund = Refund::query()->create([
                'payment_id' => $payment->id,
                'order_id' => $order->id,
                'order_item_id' => $item->id,
                'amount' => $amount->__toString(),
                'currency' => $order->currency,
                'reason' => $reason,
                'status' => RefundStatus::Completed,
                'created_by' => $user->id,
                'approved_by' => $user->id,
                'approved_at' => now(),
            ]);

            $payment->load('refunds');
            $remaining = BigDecimal::of($payment->amount_base)->minus($payment->refunded());

            $payment->update([
                'status' => $remaining->compareTo(BigDecimal::zero()) === 0
                    ? PaymentStatus::Refunded
                    : PaymentStatus::PartiallyRefunded,
            ]);

            $item->update([
                'status' => OrderItemStatus::Returned,
                'returned_at' => now(),
                'returned_by' => $user->id,
                'cancellation_reason' => $reason,
            ]);

            app(OrderEventService::class)->log(
                $order,
                OrderEventType::ItemReturned,
                $user,
                $item,
                $reason,
            );
            app(OrderEventService::class)->log(
                $order,
                OrderEventType::RefundCompleted,
                $user,
                $item,
                'Reembolso de '.$amount->__toString().' '.$order->currency->value,
            );

            app(AuditLogger::class)->log(
                AuditEvent::ItemReturned,
                $item,
                actor: $user,
                description: 'Item returned: '.$item->product_name.' ('.$reason.')',
            );
            app(AuditLogger::class)->log(
                AuditEvent::RefundCompleted,
                $refund,
                actor: $user,
                description: 'Refund completed: '.$amount->__toString().' '.$order->currency->value,
            );

            app(InventoryService::class)->registerReturn($item->refresh(), $user);

            return $refund;
        });
    }
}
