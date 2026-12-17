<?php

namespace App\Services;

use App\Enums\AuditEvent;
use App\Enums\Currency;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethodType;
use App\Enums\PaymentStatus;
use App\Enums\PrinterKind;
use App\Models\CashSession;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\RestaurantProfile;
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
        $method = PaymentMethod::query()->with('translations')->findOrFail($data['payment_method_id']);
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

        $result = DB::transaction(function () use (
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
            $locked->load('items.modifiers', 'payments.refunds');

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

            $locked->load('payments.refunds');

            if (BigDecimal::of($locked->balance())->compareTo(BigDecimal::zero()) === 0) {
                $locked->update(['status' => OrderStatus::Paid]);
            }

            return ['payment' => $payment->load('method'), 'duplicate' => false];
        });

        if (! $result['duplicate']) {
            // La impresión se encola fuera de la transacción de dinero: el
            // pago queda registrado aunque la impresora falle o tarde.
            $payment = $result['payment'];
            $profile = RestaurantProfile::current();

            app(PrintService::class)->enqueue(
                'receipt',
                $payment->id,
                [
                    'payment_id' => $payment->id,
                    'restaurant' => $profile->commercial_name,
                    'address' => $profile->address,
                    'phone' => $profile->phone,
                    'method' => app(PrintTextService::class)->combine(
                        $method->translate('name', 'es'),
                        $method->translate('name', 'ko'),
                    ),
                    'amount' => $payment->currency->format($payment->amount, $data['locale'] ?? null),
                    'date' => now()->translatedFormat('d/m H:i'),
                    'equivalents' => [],
                    'footer' => $profile->salesPrintSettings()['footer_message'] ?? null,
                ],
                PrinterKind::Cash,
            );
        }

        return $result;
    }

    /**
     * Registra efectivo recibido en varias monedas en una sola transacción.
     * El saldo se aplica en orden PYG, USD, BRL y el vuelto se calcula en la
     * moneda de cada entrega. Cada moneda guarda su propia tasa.
     *
     * @param  array<string, string|int|null>  $amountsByCurrency
     * @return array{payments: array<int, Payment>}
     */
    public function confirmCashBundle(
        Order $order,
        array $amountsByCurrency,
        User $user,
        CashSession $session,
        string $idempotencyKey,
    ): array {
        $method = PaymentMethod::query()
            ->where('type', PaymentMethodType::Cash)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->first();

        if (! $method) {
            throw new RuntimeException(__('cash.errors.method_inactive'));
        }

        $currencyService = app(CurrencyService::class);
        $entries = [];
        $totalBase = BigDecimal::zero();

        foreach (Currency::cases() as $currency) {
            $raw = $amountsByCurrency[$currency->value] ?? null;

            if ($raw === null || trim((string) $raw) === '') {
                continue;
            }

            $amount = BigDecimal::of((string) $raw)->toScale(4, RoundingMode::HalfUp);

            if ($amount->compareTo(BigDecimal::zero()) <= 0) {
                continue;
            }

            $rate = BigDecimal::of($currencyService->rate($currency, $order->currency));
            $receivedBase = $amount->multipliedBy($rate)->toScale(4, RoundingMode::HalfUp);
            $entries[] = [
                'currency' => $currency,
                'amount' => $amount,
                'rate' => $rate,
                'received_base' => $receivedBase,
            ];
            $totalBase = $totalBase->plus($receivedBase);
        }

        if ($entries === []) {
            throw new RuntimeException(__('cash.errors.invalid_amount'));
        }

        return DB::transaction(function () use (
            $order,
            $method,
            $session,
            $user,
            $entries,
            $totalBase,
            $idempotencyKey,
        ): array {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $locked->load('items.modifiers', 'payments.refunds');
            $balance = BigDecimal::of($locked->balance());

            if ($totalBase->compareTo($balance) > 0) {
                throw new RuntimeException(__('cash.errors.payment_exceeds_balance'));
            }

            $remaining = $balance;
            $payments = [];

            foreach ($entries as $entry) {
                $key = $idempotencyKey.'-'.strtolower($entry['currency']->value);

                if (Payment::query()->where('idempotency_key', $key)->exists()) {
                    continue;
                }

                $receivedBase = $entry['received_base'];
                $appliedBase = $receivedBase->compareTo($remaining) > 0 ? $remaining : $receivedBase;
                $appliedBase = $appliedBase->toScale(4, RoundingMode::HalfUp);
                $appliedAmount = $appliedBase->dividedBy($entry['rate'], 12, RoundingMode::HalfUp)
                    ->toScale(4, RoundingMode::HalfUp);
                $change = $entry['amount']->minus($appliedAmount)->toScale(4, RoundingMode::HalfUp);

                if ($change->isNegative()) {
                    $change = BigDecimal::zero();
                }

                $payment = Payment::query()->create([
                    'order_id' => $locked->id,
                    'payment_method_id' => $method->id,
                    'cash_session_id' => $session->id,
                    'amount' => $appliedAmount->__toString(),
                    'currency' => $entry['currency'],
                    'exchange_rate' => $entry['rate']->toScale(8, RoundingMode::HalfUp)->__toString(),
                    'amount_base' => $appliedBase->__toString(),
                    'received_amount' => $entry['amount']->__toString(),
                    'change_amount' => $change->__toString(),
                    'status' => PaymentStatus::Confirmed,
                    'idempotency_key' => $key,
                    'created_by' => $user->id,
                    'confirmed_at' => now(),
                ]);

                app(AuditLogger::class)->log(
                    AuditEvent::PaymentConfirmed,
                    $payment,
                    actor: $user,
                    description: 'Cash payment confirmed in '.$entry['currency']->value,
                );

                $payments[] = $payment;
                $remaining = $remaining->minus($appliedBase)->toScale(4, RoundingMode::HalfUp);
            }

            if ($remaining->compareTo(BigDecimal::zero()) === 0) {
                $locked->update(['status' => OrderStatus::Paid]);
            }

            return ['payments' => $payments];
        });
    }
}
