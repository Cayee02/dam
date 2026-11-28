<?php

namespace App\Services;

use App\Enums\OrderEventType;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\OrderItem;
use App\Models\User;

class OrderEventService
{
    public function log(
        Order $order,
        OrderEventType $type,
        ?User $user,
        ?OrderItem $item = null,
        ?string $description = null,
        array $metadata = [],
    ): OrderEvent {
        return OrderEvent::query()->create([
            'order_id' => $order->id,
            'order_item_id' => $item?->id,
            'event' => $type,
            'description' => $description,
            'metadata' => $metadata !== [] ? $metadata : null,
            'created_by' => $user?->id,
        ]);
    }
}
