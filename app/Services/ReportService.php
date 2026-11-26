<?php

namespace App\Services;

use App\Enums\OrderItemStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\RefundStatus;
use App\Models\CashSession;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Refund;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\Carbon;

class ReportService
{
    /**
     * @return array<string, mixed>
     */
    public function daily(Carbon $date): array
    {
        $payments = Payment::query()
            ->with('method')
            ->whereDate('confirmed_at', $date->toDateString())
            ->whereIn('status', [PaymentStatus::Confirmed, PaymentStatus::PartiallyRefunded])
            ->get();

        $refunds = Refund::query()
            ->whereDate('created_at', $date->toDateString())
            ->where('status', RefundStatus::Completed)
            ->get();

        $gross = $this->sum($payments->map(fn (Payment $payment) => $payment->amount_base));
        $refunded = $this->sum($refunds->map(fn (Refund $refund) => $refund->amount));

        $byMethod = $payments->groupBy('payment_method_id')->map(function ($items) {
            $first = $items->first();

            return [
                'label' => $first->method->translate('name'),
                'count' => $items->count(),
                'total' => $this->sum($items->map(fn (Payment $payment) => $payment->amount_base)),
            ];
        })->sortByDesc('total')->values()->all();

        $paidOrders = Order::query()
            ->whereDate('updated_at', $date->toDateString())
            ->where('status', OrderStatus::Paid)
            ->count();

        return [
            'date' => $date,
            'gross' => $gross,
            'refunded' => $refunded,
            'net' => BigDecimal::of($gross)->minus($refunded)->toScale(4, RoundingMode::HalfUp)->__toString(),
            'payments_count' => $payments->count(),
            'paid_orders' => $paidOrders,
            'by_method' => $byMethod,
            'recent' => $payments->sortByDesc('confirmed_at')->take(10)->values()->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function sales(array $filters = []): array
    {
        $from = $filters['from'] ?? null;
        $to = $filters['to'] ?? null;
        $productId = $filters['product_id'] ?? null;
        $methodId = $filters['payment_method_id'] ?? null;
        $userId = $filters['user_id'] ?? null;

        $items = OrderItem::query()
            ->with('order')
            ->whereNotIn('status', [OrderItemStatus::Cancelled, OrderItemStatus::Returned])
            ->when($from, fn ($query) => $query->whereDate('added_at', '>=', $from))
            ->when($to, fn ($query) => $query->whereDate('added_at', '<=', $to))
            ->when($productId, fn ($query) => $query->where('product_id', $productId))
            ->get();

        $products = $items->groupBy('product_name')->map(function ($lines) {
            return [
                'name' => $lines->first()->product_name,
                'quantity' => $this->sum($lines->map(fn (OrderItem $item) => $item->quantity)),
                'total' => $this->sum($lines->map(fn (OrderItem $item) => BigDecimal::of($item->quantity)->multipliedBy($item->unit_price)->__toString())),
            ];
        })->sortByDesc('total')->values()->all();

        $payments = Payment::query()
            ->with(['method', 'creator'])
            ->whereIn('status', [PaymentStatus::Confirmed, PaymentStatus::PartiallyRefunded])
            ->when($from, fn ($query) => $query->whereDate('confirmed_at', '>=', $from))
            ->when($to, fn ($query) => $query->whereDate('confirmed_at', '<=', $to))
            ->when($methodId, fn ($query) => $query->where('payment_method_id', $methodId))
            ->when($userId, fn ($query) => $query->where('created_by', $userId))
            ->get();

        $methods = $payments->groupBy('payment_method_id')->map(function ($lines) {
            return [
                'name' => $lines->first()->method->translate('name'),
                'count' => $lines->count(),
                'total' => $this->sum($lines->map(fn (Payment $payment) => $payment->amount_base)),
            ];
        })->sortByDesc('total')->values()->all();

        $users = $payments->groupBy('created_by')->map(function ($lines) {
            return [
                'name' => $lines->first()->creator->name,
                'count' => $lines->count(),
                'total' => $this->sum($lines->map(fn (Payment $payment) => $payment->amount_base)),
            ];
        })->sortByDesc('total')->values()->all();

        $refunds = Refund::query()
            ->where('status', RefundStatus::Completed)
            ->when($from, fn ($query) => $query->whereDate('created_at', '>=', $from))
            ->when($to, fn ($query) => $query->whereDate('created_at', '<=', $to))
            ->get();

        $gross = $this->sum($payments->map(fn (Payment $payment) => $payment->amount_base));
        $refunded = $this->sum($refunds->map(fn (Refund $refund) => $refund->amount));

        return [
            'products' => $products,
            'methods' => $methods,
            'users' => $users,
            'gross' => $gross,
            'refunded' => $refunded,
            'net' => BigDecimal::of($gross)->minus($refunded)->toScale(4, RoundingMode::HalfUp)->__toString(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function cashSummary(?int $sessionId = null): array
    {
        $session = $sessionId
            ? CashSession::query()->find($sessionId)
            : CashSession::query()->latest('opened_at')->first();

        if (! $session) {
            return ['session' => null, 'currencies' => [], 'net' => '0.0000', 'refunds' => '0.0000'];
        }

        $session->load('currencies', 'payments.method');
        $paymentIds = $session->payments->pluck('id');

        $refunds = Refund::query()
            ->whereIn('payment_id', $paymentIds)
            ->where('status', RefundStatus::Completed)
            ->get();

        $refunded = $this->sum($refunds->map(fn (Refund $refund) => $refund->amount));
        $gross = $this->sum($session->payments->map(fn (Payment $payment) => $payment->amount_base));

        return [
            'session' => $session,
            'currencies' => $session->currencies,
            'payments' => $session->payments,
            'gross' => $gross,
            'refunded' => $refunded,
            'net' => BigDecimal::of($gross)->minus($refunded)->toScale(4, RoundingMode::HalfUp)->__toString(),
        ];
    }

    /**
     * @param  iterable<string|int|float|null>  $values
     */
    private function sum(iterable $values): string
    {
        $total = BigDecimal::zero();

        foreach ($values as $value) {
            if ($value !== null && $value !== '') {
                $total = $total->plus((string) $value);
            }
        }

        return $total->toScale(4, RoundingMode::HalfUp)->__toString();
    }
}
