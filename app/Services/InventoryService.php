<?php

namespace App\Services;

use App\Enums\AuditEvent;
use App\Enums\OrderEventType;
use App\Enums\StockDirection;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\RestaurantProfile;
use App\Models\StockMovement;
use App\Models\User;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class InventoryService
{
    public function enabled(): bool
    {
        return (bool) RestaurantProfile::current()->inventory_enabled;
    }

    public function shouldTrack(Product $product): bool
    {
        return $this->enabled() && (bool) $product->track_inventory;
    }

    public function adjust(
        Product $product,
        StockDirection $direction,
        string $quantity,
        string $reason,
        ?User $user,
        ?Model $reference = null,
    ): StockMovement {
        $amount = BigDecimal::of($quantity)->toScale(4, RoundingMode::HalfUp);

        if ($amount->compareTo(BigDecimal::zero()) <= 0) {
            throw new RuntimeException(__('inventory.quantity_required'));
        }

        return DB::transaction(function () use ($product, $direction, $amount, $reason, $user, $reference): StockMovement {
            $locked = Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();
            $current = BigDecimal::of($locked->stock_quantity ?? '0');
            $delta = $direction === StockDirection::In ? $amount : $amount->negated();
            $after = $current->plus($delta)->toScale(4, RoundingMode::HalfUp);

            $locked->update(['stock_quantity' => $after->__toString()]);

            $movement = StockMovement::query()->create([
                'product_id' => $locked->id,
                'direction' => $direction,
                'quantity' => $amount->__toString(),
                'stock_after' => $after->__toString(),
                'reason' => $reason,
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
                'created_by' => $user?->id,
            ]);

            app(AuditLogger::class)->log(
                AuditEvent::StockAdjusted,
                $movement,
                actor: $user,
                description: 'Stock '.$direction->value.' '.$amount->__toString().' · '.$locked->name,
            );

            return $movement;
        });
    }

    public function registerSale(OrderItem $item, ?User $user): void
    {
        if (! $item->product || ! $this->shouldTrack($item->product)) {
            return;
        }

        $this->adjust(
            $item->product,
            StockDirection::Out,
            $item->quantity,
            'Venta pedido #'.$item->order_id,
            $user,
            $item,
        );

        if ($item->order) {
            app(OrderEventService::class)->log(
                $item->order,
                OrderEventType::StockAdjusted,
                $user,
                $item,
                'Stock descontado: '.$item->product_name,
            );
        }
    }

    public function registerReturn(OrderItem $item, ?User $user): void
    {
        if (! $item->product || ! $this->shouldTrack($item->product)) {
            return;
        }

        $this->adjust(
            $item->product,
            StockDirection::In,
            $item->quantity,
            'Devolución pedido #'.$item->order_id,
            $user,
            $item,
        );
    }
}
