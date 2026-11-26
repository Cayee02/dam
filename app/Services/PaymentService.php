<?php

namespace App\Services;

use App\Enums\AuditEvent;
use App\Enums\Currency;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethodType;
use App\Enums\PaymentStatus;
use App\Models\CashSession;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\User;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PaymentService
{
    /**
     * @param  array<string, mixed>  $data
     * @return array{payment: Payment, duplicate: bool}
     */
    public function confirm(array $data, User $user, CashSession $session): array
    {
        $order = Order::query()->findOrFail($data['order_id']);
        $method = PaymentMethod::query()->findOrFail($data['payment_method_id']);
        $key = is_string($data['idempotency_key'] ?? null) ? $data['idempotency_key'] : null;

        if ($key) {
            $existing = Payment::query()->where('idempotency_key', $key)->first();

            if ($existing) {
                return ['payment' => $existing, 'duplicate' => true];
            }
        }

        if (! $method->is_active) {
            throw new RuntimeException(__('cash.errors.method_inactive'));
        }

        if ($method->requires_reference && blank($data['reference'] ?? null)) {
            throw new RuntimeException(__('cash.errors.reference_required'));
        }

        $amount = BigDecimal::of((string) $data['amount'])->toScale(4, RoundingMode::HalfUp);

        if ($amount->compareTo(BigDecimal::zero()) <= 0) {
            throw new RuntimeException(__('cash.errors.invalid_amount'));
        }

        $currency = Currency::from($data['currency']);
        $rate = BigDecimal::of(app(CurrencyService::class)->rate($currency, $order->currency));
        $amountBase = $amount->multipliedBy($rate)->toScale(4, RoundingMode::HalfUp);

        $received = null;
        $change = null;

        if ($method->type === PaymentMethodType::Cash) {
            $received = BigDecimal::of((string) ($data['received_amount'] ?? 0))->toScale(4, RoundingMode::HalfUp);

            if ($received->compareTo($amount) < 0) {
                throw new RuntimeException(__('cash.errors.received_less_than_amount'));
            }

            $change = $received->minus($amount)->toScale(4, RoundingMode::HalfUp);
        }

        return DB::transaction(function () use (
            $order,
            $method,
            $session,
            $user,
            $key,
            $data,
            $amount,
            $currency,
            $rate,
            $amountBase,
            $received,
            $change,
        ): array {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $locked->load('payments');

            $balance = BigDecimal::of($locked->balance());

            if ($amountBase->compareTo($balance) > 0) {
                throw new RuntimeException(__('cash.errors.payment_exceeds_balance'));
            }

            $payment = Payment::query()->create([
                'order_id' => $locked->id,
                'payment_method_id' => $method->id,
                'cash_session_id' => $session->id,
                'amount' => $amount->__toString(),
                'currency' => $currency,
                'exchange_rate' => $rate->toScale(8, RoundingMode::HalfUp)->__toString(),
                'amount_base' => $amountBase->__toString(),
                'reference' => $data['reference'] ?? null,
                'received_amount' => $received?->__toString(),
                'change_amount' => $change?->__toString(),
                'guest_number' => $data['guest_number'] ?? null,
                'status' => PaymentStatus::Confirmed,
                'idempotency_key' => $key,
                'created_by' => $user->id,
                'confirmed_at' => now(),
            ]);

            app(AuditLogger::class)->log(
                AuditEvent::PaymentConfirmed,
                $payment,
                actor: $user,
                description: 'Payment confirmed: '.$payment->amount_base.' '.($payment->currency->value).' (order '.$locked->id.')',
            );

            $locked->load('payments');

            if (BigDecimal::of($locked->balance())->compareTo(BigDecimal::zero()) === 0) {
                $locked->update(['status' => OrderStatus::Paid]);
            }

            return ['payment' => $payment->load('method'), 'duplicate' => false];
        });
    }
}
