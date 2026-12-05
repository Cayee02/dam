<?php

namespace App\Services;

use App\Enums\SplitMode;
use App\Models\Order;
use App\Models\OrderItem;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SplitService
{
    /**
     * @param  array<int, int|null>  $assignments
     * @param  array<int, string>  $manualAmounts
     * @return array<int, array<string, mixed>>
     */
    public function calculate(
        Order $order,
        SplitMode $mode,
        array $assignments = [],
        array $manualAmounts = [],
    ): array {
        $order->load(['items.modifiers', 'payments.refunds', 'session']);
        $total = BigDecimal::of($order->total());
        $guests = max(1, (int) ($order->session?->guest_count ?? 1));

        $shares = [];
        for ($guest = 1; $guest <= $guests; $guest++) {
            $shares[$guest] = BigDecimal::zero();
        }

        if ($mode === SplitMode::None) {
            $rows = [[
                'guest' => null,
                'label' => __('cash.split_modes.none'),
                'total' => $total->toScale(4, RoundingMode::HalfUp)->__toString(),
            ]];
        } elseif ($mode === SplitMode::Manual) {
            $sum = BigDecimal::zero();

            for ($guest = 1; $guest <= $guests; $guest++) {
                $value = $manualAmounts[$guest] ?? '0';
                $amount = BigDecimal::of((string) $value)->toScale(4, RoundingMode::HalfUp);
                $shares[$guest] = $amount;
                $sum = $sum->plus($amount);
            }

            if ($sum->compareTo($total) !== 0) {
                throw new RuntimeException(__('cash.split.manual_mismatch'));
            }

            $rows = $this->rowsForGuests($shares, $guests);
        } else {
            foreach ($order->items as $item) {
                if ($item->status->isCancelled()) {
                    continue;
                }

                $line = BigDecimal::of($item->lineTotal());
                $assigned = $assignments[$item->id] ?? $item->assigned_to;

                if ($assigned !== null && isset($shares[(int) $assigned])) {
                    $shares[(int) $assigned] = $shares[(int) $assigned]->plus($line);

                    continue;
                }

                $share = $line->dividedBy($guests, 4, RoundingMode::Down);
                $remainder = $line->minus($share->multipliedBy($guests));

                for ($guest = 1; $guest <= $guests; $guest++) {
                    $shares[$guest] = $shares[$guest]->plus($share);
                }

                $shares[1] = $shares[1]->plus($remainder);
            }

            // Las cuotas de arriba suman el subtotal; si hay cargo por
            // servicio o descuento, se reparten proporcionalmente para que
            // la suma de las cuotas siga dando el total real de la cuenta.
            $subtotal = BigDecimal::of($order->subtotal());

            if ($subtotal->compareTo(BigDecimal::zero()) > 0 && $subtotal->compareTo($total) !== 0) {
                $scaled = [];
                $scaledSum = BigDecimal::zero();

                foreach ($shares as $guest => $share) {
                    $scaled[$guest] = $share->multipliedBy($total)
                        ->dividedBy($subtotal, 4, RoundingMode::Down);
                    $scaledSum = $scaledSum->plus($scaled[$guest]);
                }

                $scaled[1] = $scaled[1]->plus($total->minus($scaledSum));
                $shares = $scaled;
            }

            $rows = $this->rowsForGuests($shares, $guests);
        }

        $paidPerGuest = [];
        for ($guest = 1; $guest <= $guests; $guest++) {
            $paidPerGuest[$guest] = BigDecimal::zero();
        }

        $unassignedPaid = BigDecimal::zero();
        foreach ($order->payments as $payment) {
            if (! $payment->status->countsTowardsBalance()) {
                continue;
            }

            if ($payment->guest_number !== null && isset($paidPerGuest[$payment->guest_number])) {
                $paidPerGuest[$payment->guest_number] = $paidPerGuest[$payment->guest_number]->plus($payment->amount_base);
            } else {
                $unassignedPaid = $unassignedPaid->plus($payment->amount_base);
            }
        }

        if ($mode !== SplitMode::None && $unassignedPaid->compareTo(BigDecimal::zero()) > 0) {
            $share = $unassignedPaid->dividedBy($guests, 4, RoundingMode::Down);
            $remainder = $unassignedPaid->minus($share->multipliedBy($guests));

            for ($guest = 1; $guest <= $guests; $guest++) {
                $paidPerGuest[$guest] = $paidPerGuest[$guest]->plus($share);
            }
            $paidPerGuest[1] = $paidPerGuest[1]->plus($remainder);
        }

        foreach ($rows as &$row) {
            $paid = $row['guest'] === null
                ? BigDecimal::of($order->paid())
                : $paidPerGuest[$row['guest']];
            $row['paid'] = $paid->toScale(4, RoundingMode::HalfUp)->__toString();
            $row['balance'] = BigDecimal::of($row['total'])->minus($paid)->toScale(4, RoundingMode::HalfUp)->__toString();
        }
        unset($row);

        DB::transaction(function () use ($order, $mode, $rows): void {
            $order->splits()->delete();

            foreach ($rows as $row) {
                $order->splits()->create([
                    'guest_number' => $row['guest'],
                    'label' => $row['label'],
                    'amount' => $row['total'],
                    'mode' => $mode->value,
                ]);
            }

            $order->update(['split_mode' => $mode]);
        });

        return $rows;
    }

    /**
     * @param  array<int, int|null>  $assignments
     */
    public function assign(Order $order, array $assignments): void
    {
        foreach ($assignments as $itemId => $guest) {
            OrderItem::query()
                ->where('id', $itemId)
                ->where('order_id', $order->id)
                ->update(['assigned_to' => $guest ?: null]);
        }
    }

    /**
     * @param  array<int, BigDecimal>  $shares
     * @return array<int, array<string, mixed>>
     */
    private function rowsForGuests(array $shares, int $guests): array
    {
        $rows = [];

        for ($guest = 1; $guest <= $guests; $guest++) {
            $rows[] = [
                'guest' => $guest,
                'label' => __('cash.split.guest_label', ['number' => $guest]),
                'total' => $shares[$guest]->toScale(4, RoundingMode::HalfUp)->__toString(),
            ];
        }

        return $rows;
    }
}
