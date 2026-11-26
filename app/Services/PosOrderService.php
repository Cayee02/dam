<?php

namespace App\Services;

use App\Enums\AuditEvent;
use App\Enums\OrderItemStatus;
use App\Models\Modifier;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemModifier;
use App\Models\Product;
use App\Models\User;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PosOrderService
{
    public function addItem(
        Order $order,
        Product $product,
        string $quantity,
        array $modifierIds,
        ?string $observation,
        User $user,
        ?string $locale = null,
    ): OrderItem {
        if (! $product->is_available) {
            throw new RuntimeException(__('pos.errors.product_unavailable'));
        }

        $quantityValue = BigDecimal::of($quantity)->toScale(4, RoundingMode::HalfUp);

        if ($quantityValue->compareTo(BigDecimal::zero()) <= 0) {
            throw new RuntimeException(__('pos.errors.quantity_required'));
        }

        $pricing = app(ProductPricingService::class)->calculate($product, $modifierIds, $locale);
        $currencyService = app(CurrencyService::class);

        $unitPrice = $product->currency === $order->currency
            ? $product->price
            : $currencyService->convert($product->price, $product->currency, $order->currency);

        return DB::transaction(function () use (
            $order,
            $product,
            $quantityValue,
            $pricing,
            $currencyService,
            $observation,
            $user,
            $locale,
            $unitPrice,
        ): OrderItem {
            $item = OrderItem::query()->create([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'product_name' => $product->translate('name', $locale),
                'product_description' => $product->translate('description', $locale) ?: null,
                'quantity' => $quantityValue->__toString(),
                'unit_price' => $unitPrice,
                'currency' => $order->currency,
                'observation' => $observation ?: null,
                'status' => OrderItemStatus::Draft,
                'added_by' => $user->id,
                'added_at' => now(),
            ]);

            /** @var Modifier $modifier */
            foreach ($pricing['modifiers'] as $modifier) {
                $adjustment = $product->currency === $order->currency
                    ? $modifier->price_adjustment
                    : $currencyService->convert($modifier->price_adjustment, $product->currency, $order->currency);

                OrderItemModifier::query()->create([
                    'order_item_id' => $item->id,
                    'modifier_id' => $modifier->id,
                    'modifier_name' => $modifier->translate('name', $locale),
                    'price_adjustment' => $adjustment,
                ]);
            }

            app(AuditLogger::class)->log(
                AuditEvent::OrderItemAdded,
                $item,
                actor: $user,
                description: 'Item added to order: '.$item->product_name,
            );

            return $item->load('modifiers');
        });
    }

    public function removeItem(OrderItem $item, User $user): void
    {
        if (! $item->status->isDraft()) {
            throw new RuntimeException(__('pos.errors.item_not_draft'));
        }

        $name = $item->product_name;
        $order = $item->order;

        DB::transaction(function () use ($item, $user, $name, $order): void {
            $item->delete();

            app(AuditLogger::class)->log(
                AuditEvent::OrderItemRemoved,
                $order,
                actor: $user,
                description: 'Draft item removed from order: '.$name,
            );
        });
    }
}
