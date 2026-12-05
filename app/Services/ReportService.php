<?php

namespace App\Services;

use App\Enums\Currency;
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
            ->with(['method.translations', 'creator'])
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
            ->with(['method.translations', 'creator'])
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

        $session->load('currencies', 'payments.method.translations');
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
     * Consumos del día: un registro por pedido, sin agrupar por mesa.
     *
     * Cada pedido recibe un número de cliente por mesa y día. La misma mesa
     * puede repetirse tantas veces como visitas tenga; los totales nunca se
     * fusionan entre pedidos.
     *
     * El día se define por la fecha de creación del pedido, no por la fecha
     * de cada línea: una mesa abierta antes de medianoche conserva su visita
     * completa en el día en que se abrió.
     *
     * Los totales se separan por moneda del pedido; nunca se suman monedas
     * distintas en un mismo importe.
     *
     * @return array{date: Carbon, consumptions: array<int, array<string, mixed>>, consumptions_count: int, items_count: string, totals: array<int, array{currency: Currency, total: string}>}
     */
    public function consumptions(Carbon $date): array
    {
        $orders = Order::query()
            ->with([
                'session.table.area',
                'session.opener',
                'creator',
                'items' => fn ($query) => $query->orderBy('added_at')->orderBy('id'),
                'items.modifiers',
                'items.addedBy',
                'payments.method.translations',
                'payments.creator',
                'payments.refunds',
            ])
            ->whereDate('created_at', $date->toDateString())
            ->where('status', '!=', OrderStatus::Cancelled)
            ->whereHas('items', fn ($query) => $query->whereNotIn('status', [
                OrderItemStatus::Cancelled->value,
                OrderItemStatus::Returned->value,
            ]))
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $sequences = [];
        $rows = [];
        $itemsCount = BigDecimal::zero();
        $dayTotals = [];

        foreach ($orders as $order) {
            $table = $order->session?->table;
            $tableId = $table?->id ?? 0;
            $sequences[$tableId] = ($sequences[$tableId] ?? 0) + 1;

            $activeItems = $order->items
                ->reject(fn (OrderItem $item) => $item->status->isCancelled())
                ->values();

            $orderItemsCount = BigDecimal::zero();
            foreach ($activeItems as $item) {
                $orderItemsCount = $orderItemsCount->plus($item->quantity);
            }

            $subtotal = $order->subtotal();
            $serviceCharge = $order->serviceChargeAmount();
            $discount = $order->discountAmount();
            $total = $order->total();
            $paid = $order->paid();
            $balance = $order->balance();

            $paymentState = BigDecimal::of($balance)->compareTo(BigDecimal::zero()) <= 0
                ? 'paid'
                : (BigDecimal::of($paid)->compareTo(BigDecimal::zero()) > 0 ? 'partial' : 'pending');

            $rows[] = [
                'order' => $order,
                'table' => $table?->name ?? '—',
                'area' => $table?->area?->name,
                'client_number' => $sequences[$tableId],
                'label' => __('reports.consumptions.table_client', [
                    'table' => $table?->name ?? '—',
                    'client' => $sequences[$tableId],
                ]),
                'waiter' => $order->creator?->name ?? $order->session?->opener?->name,
                'opened_at' => $order->session?->opened_at,
                'created_at' => $order->created_at,
                'guest_count' => $order->session?->guest_count,
                'items' => $activeItems,
                'items_count' => $orderItemsCount->toScale(4, RoundingMode::HalfUp)->__toString(),
                'subtotal' => $subtotal,
                'service_charge' => $serviceCharge,
                'has_service_charge' => BigDecimal::of($serviceCharge)->compareTo(BigDecimal::zero()) > 0,
                'discount' => $discount,
                'has_discount' => BigDecimal::of($discount)->compareTo(BigDecimal::zero()) > 0,
                'total' => $total,
                'paid' => $paid,
                'balance' => $balance,
                'has_balance' => BigDecimal::of($balance)->compareTo(BigDecimal::zero()) > 0,
                'payment_state' => $paymentState,
            ];

            $itemsCount = $itemsCount->plus($orderItemsCount);
            $currencyCode = $order->currency->value;
            $dayTotals[$currencyCode] = ($dayTotals[$currencyCode] ?? BigDecimal::zero())->plus($total);
        }

        $totals = [];

        foreach ($dayTotals as $currencyCode => $amount) {
            $totals[] = [
                'currency' => Currency::from($currencyCode),
                'total' => $amount->toScale(4, RoundingMode::HalfUp)->__toString(),
            ];
        }

        return [
            'date' => $date,
            'consumptions' => $rows,
            'consumptions_count' => count($rows),
            'items_count' => $itemsCount->toScale(4, RoundingMode::HalfUp)->__toString(),
            'totals' => $totals,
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
