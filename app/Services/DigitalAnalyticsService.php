<?php

namespace App\Services;

use App\Enums\DigitalEventType;
use App\Enums\DigitalOrderStatus;
use App\Enums\OrderSource;
use App\Enums\ServiceRequestType;
use App\Models\DigitalEvent;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\ServiceRequest;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class DigitalAnalyticsService
{
    /** @return array<string, mixed> */
    public function summary(Carbon $from, Carbon $to): array
    {
        $start = $from->copy()->startOfDay();
        $end = $to->copy()->endOfDay();

        $events = DigitalEvent::query()
            ->whereBetween('occurred_at', [$start, $end])
            ->get(['type', 'dining_table_id', 'occurred_at']);

        $scans = $this->countEvents($events, DigitalEventType::QrScan);
        $orders = $this->countEvents($events, DigitalEventType::DigitalOrder);
        $confirmations = $this->countEvents($events, DigitalEventType::DigitalOrderConfirmed);
        $requests = $this->countEvents($events, DigitalEventType::ServiceRequest);

        return [
            'from' => $start,
            'to' => $end,
            'scans' => $scans,
            'orders' => $orders,
            'confirmations' => $confirmations,
            'requests' => $requests,
            'conversion' => $scans > 0
                ? BigDecimal::of($orders)->multipliedBy('100')->dividedBy($scans, 1, RoundingMode::HalfUp)->__toString()
                : null,
            'by_day' => $this->byDay($events),
            'by_table' => $this->byTable($events),
            'by_request_type' => $this->byRequestType($start, $end),
            'by_order_status' => $this->byOrderStatus($start, $end),
            'avg_attention_minutes' => $this->averageAttention($start, $end),
        ];
    }

    /** @param  Collection<int, DigitalEvent>  $events */
    private function countEvents($events, DigitalEventType $type): int
    {
        return $events->filter(fn (DigitalEvent $event): bool => $event->type === $type)->count();
    }

    /** @param  Collection<int, DigitalEvent>  $events
     * @return array<int, array{date: string, scans: int, orders: int, requests: int}>
     */
    private function byDay($events): array
    {
        $rows = [];

        foreach ($events->groupBy(fn (DigitalEvent $event): string => $event->occurred_at->toDateString()) as $date => $dayEvents) {
            $rows[] = [
                'date' => (string) $date,
                'scans' => $this->countEvents($dayEvents, DigitalEventType::QrScan),
                'orders' => $this->countEvents($dayEvents, DigitalEventType::DigitalOrder),
                'requests' => $this->countEvents($dayEvents, DigitalEventType::ServiceRequest),
            ];
        }

        usort($rows, fn (array $a, array $b): int => strcmp($a['date'], $b['date']));

        return $rows;
    }

    /** @param  Collection<int, DigitalEvent>  $events
     * @return array<int, array{table: string, scans: int, orders: int, requests: int}>
     */
    private function byTable($events): array
    {
        $tableIds = $events->pluck('dining_table_id')->filter()->unique()->all();

        if ($tableIds === []) {
            return [];
        }

        $names = DiningTable::query()->whereIn('id', $tableIds)->pluck('name', 'id');
        $rows = [];

        foreach ($events->groupBy('dining_table_id') as $tableId => $tableEvents) {
            if (! $tableId) {
                continue;
            }

            $rows[] = [
                'table' => (string) ($names[$tableId] ?? '—'),
                'scans' => $this->countEvents($tableEvents, DigitalEventType::QrScan),
                'orders' => $this->countEvents($tableEvents, DigitalEventType::DigitalOrder),
                'requests' => $this->countEvents($tableEvents, DigitalEventType::ServiceRequest),
            ];
        }

        usort($rows, fn (array $a, array $b): int => $b['scans'] <=> $a['scans']);

        return $rows;
    }

    /** @return array<int, array{label: string, total: int}> */
    private function byRequestType(Carbon $start, Carbon $end): array
    {
        return ServiceRequest::query()
            ->whereBetween('created_at', [$start, $end])
            ->get(['type'])
            ->countBy(fn (ServiceRequest $request): string => $request->type->value)
            ->map(fn (int $total, string $value): array => [
                'label' => ServiceRequestType::from($value)->label(),
                'total' => $total,
            ])
            ->values()
            ->all();
    }

    /** @return array<int, array{label: string, total: int}> */
    private function byOrderStatus(Carbon $start, Carbon $end): array
    {
        return Order::query()
            ->where('source', OrderSource::Digital)
            ->whereBetween('created_at', [$start, $end])
            ->get(['digital_status'])
            ->filter(fn (Order $order): bool => $order->digital_status !== null)
            ->countBy(fn (Order $order): string => $order->digital_status->value)
            ->map(fn (int $total, string $value): array => [
                'label' => DigitalOrderStatus::from($value)->label(),
                'total' => $total,
            ])
            ->values()
            ->all();
    }

    private function averageAttention(Carbon $start, Carbon $end): ?string
    {
        $attended = ServiceRequest::query()
            ->whereBetween('created_at', [$start, $end])
            ->whereNotNull('attended_at')
            ->get(['created_at', 'attended_at']);

        if ($attended->isEmpty()) {
            return null;
        }

        $minutes = $attended->sum(fn (ServiceRequest $request): int => $request->created_at->diffInMinutes($request->attended_at));

        return BigDecimal::of($minutes)
            ->dividedBy($attended->count(), 0, RoundingMode::HalfUp)
            ->__toString();
    }
}
