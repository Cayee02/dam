<?php

namespace App\Services;

use App\Enums\AuditEvent;
use App\Enums\CashSessionStatus;
use App\Enums\Currency;
use App\Enums\PaymentMethodType;
use App\Models\CashSession;
use App\Models\CashSessionCurrency;
use App\Models\User;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CashSessionService
{
    public function current(): ?CashSession
    {
        return CashSession::query()->where('status', CashSessionStatus::Open)->latest('opened_at')->first();
    }

    public function requireOpen(): CashSession
    {
        $session = $this->current();

        if (! $session) {
            throw new RuntimeException(__('cash.errors.no_open_session'));
        }

        return $session;
    }

    /**
     * @param  array<string, string|null>  $openingAmounts
     */
    public function open(User $user, array $openingAmounts): CashSession
    {
        if ($this->current()) {
            throw new RuntimeException(__('cash.errors.session_already_open'));
        }

        return DB::transaction(function () use ($user, $openingAmounts): CashSession {
            $session = CashSession::query()->create([
                'status' => CashSessionStatus::Open,
                'opened_by' => $user->id,
                'opened_at' => now(),
            ]);

            foreach ($openingAmounts as $code => $amount) {
                if ($amount === null || $amount === '') {
                    continue;
                }

                CashSessionCurrency::query()->create([
                    'cash_session_id' => $session->id,
                    'currency' => Currency::from($code),
                    'opening_amount' => BigDecimal::of($amount)->toScale(4, RoundingMode::HalfUp)->__toString(),
                ]);
            }

            app(AuditLogger::class)->log(
                AuditEvent::CashSessionOpened,
                $session,
                actor: $user,
                description: 'Cash session opened by '.$user->name,
            );

            return $session->load('currencies');
        });
    }

    /**
     * @param  array<string, string|null>  $countedAmounts
     */
    public function close(CashSession $session, User $user, array $countedAmounts): CashSession
    {
        if ($session->status !== CashSessionStatus::Open) {
            throw new RuntimeException(__('cash.errors.no_open_session'));
        }

        $session->load('currencies', 'payments.method');

        return DB::transaction(function () use ($session, $user, $countedAmounts): CashSession {
            foreach ($session->currencies as $row) {
                $countedValue = $countedAmounts[$row->currency->value] ?? null;
                $counted = $countedValue !== null && $countedValue !== ''
                    ? BigDecimal::of($countedValue)->toScale(4, RoundingMode::HalfUp)
                    : BigDecimal::of($row->opening_amount);

                $expected = BigDecimal::of($row->opening_amount);

                foreach ($session->payments as $payment) {
                    if ($payment->currency === $row->currency
                        && $payment->method->type === PaymentMethodType::Cash
                        && $payment->status->countsTowardsBalance()
                    ) {
                        $expected = $expected->plus($payment->amount);
                    }
                }

                $row->update([
                    'counted_amount' => $counted->__toString(),
                    'difference' => $counted->minus($expected)->toScale(4, RoundingMode::HalfUp)->__toString(),
                ]);
            }

            $session->update([
                'status' => CashSessionStatus::Closed,
                'closed_by' => $user->id,
                'closed_at' => now(),
            ]);

            app(AuditLogger::class)->log(
                AuditEvent::CashSessionClosed,
                $session,
                ['status' => CashSessionStatus::Open->value],
                ['status' => CashSessionStatus::Closed->value],
                actor: $user,
                description: 'Cash session closed by '.$user->name,
            );

            return $session->refresh()->load('currencies');
        });
    }
}
