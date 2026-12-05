<?php

namespace App\Services;

use App\Enums\AuditEvent;
use App\Enums\ChargeType;
use App\Models\Order;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DiscountService
{
    public function apply(Order $order, ChargeType $type, string $value, ?string $reason, User $user): Order
    {
        if (BigDecimal::of($value)->compareTo(BigDecimal::zero()) <= 0) {
            throw new RuntimeException(__('cash.discount.errors.value_required'));
        }

        $reason = $reason !== null ? trim($reason) : '';
        $reason = $reason === '' ? null : $reason;

        return DB::transaction(function () use ($order, $type, $value, $reason, $user): Order {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            $this->guardNoConfirmedPayments($locked);

            $old = [
                'discount_type' => $locked->discount_type?->value,
                'discount_value' => $locked->discount_value,
            ];

            $locked->update([
                'discount_type' => $type,
                'discount_value' => $value,
                'discount_reason' => $reason,
                'discount_applied_by' => $user->id,
                'discount_applied_at' => now(),
            ]);

            app(AuditLogger::class)->log(
                AuditEvent::DiscountApplied,
                $locked,
                $old,
                ['discount_type' => $type->value, 'discount_value' => $value, 'reason' => $reason],
                actor: $user,
                description: 'Discount applied'.($reason ? ': '.$reason : ''),
            );

            return $locked->fresh(['items.modifiers', 'payments.refunds']);
        });
    }

    public function remove(Order $order, User $user): Order
    {
        return DB::transaction(function () use ($order, $user): Order {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! $locked->discount_type) {
                return $locked;
            }

            $this->guardNoConfirmedPayments($locked);

            $old = [
                'discount_type' => $locked->discount_type->value,
                'discount_value' => $locked->discount_value,
            ];

            $locked->update([
                'discount_type' => null,
                'discount_value' => null,
                'discount_reason' => null,
                'discount_applied_by' => null,
                'discount_applied_at' => null,
            ]);

            app(AuditLogger::class)->log(
                AuditEvent::DiscountRemoved,
                $locked,
                $old,
                [],
                actor: $user,
            );

            return $locked->fresh(['items.modifiers', 'payments.refunds']);
        });
    }

    private function guardNoConfirmedPayments(Order $order): void
    {
        $order->load('payments.refunds');

        if (BigDecimal::of($order->paid())->compareTo(BigDecimal::zero()) > 0) {
            throw new RuntimeException(__('cash.discount.errors.has_payments'));
        }
    }
}
