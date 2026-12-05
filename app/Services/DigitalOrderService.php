<?php

namespace App\Services;

use App\Enums\DigitalOrderStatus;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Models\CustomerSession;
use App\Models\Order;
use App\Models\RestaurantProfile;
use App\Models\TableSession;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DigitalOrderService
{
    public function __construct(
        private DigitalCartService $cart,
        private PosOrderService $orders,
        private DigitalEventService $events,
    ) {}

    public function submit(CustomerSession $customer): Order
    {
        $lines = $this->cart->detailed($customer, app()->getLocale());

        if ($lines === []) {
            throw new RuntimeException(__('portal.cart.empty'));
        }

        $qr = $customer->qr;

        if (! $qr || ! $qr->table?->is_active) {
            throw new RuntimeException(__('portal.invalid_qr.message'));
        }

        $session = $qr->table->activeSession;

        if (! $session) {
            throw new RuntimeException(__('portal.cart.no_session'));
        }

        $settings = RestaurantProfile::current()->smartDiningSettings();

        if (! ($settings['digital_orders_enabled'] ?? true)) {
            throw new RuntimeException(__('portal.cart.disabled'));
        }

        $payload = collect($lines)->map(fn (array $line): array => [
            'product_id' => $line['product_id'],
            'quantity' => $line['quantity'],
            'modifiers' => $line['modifiers'],
            'observation' => $line['observation'],
        ])->values()->all();

        $reference = hash('sha256', $customer->visitor_token.'|'.json_encode($payload).'|'.now()->format('YmdH'));

        $direct = ($settings['order_modality'] ?? 'confirmation') === 'direct';
        $locale = app()->getLocale();

        return DB::transaction(function () use ($session, $lines, $reference, $direct, $locale, $customer): Order {
            // Bloquea la sesión de mesa para que dos envíos simultáneos
            // (doble toque, reintento de red) no creen pedidos duplicados.
            $lockedSession = TableSession::query()->whereKey($session->id)->lockForUpdate()->firstOrFail();

            $existing = Order::query()->where('digital_reference', $reference)->first();

            if ($existing) {
                $this->cart->clear($customer);

                return $existing;
            }

            $order = $lockedSession->activeOrders()->first();

            if (! $order) {
                $profile = RestaurantProfile::current();

                $order = Order::query()->create([
                    'table_session_id' => $lockedSession->id,
                    'status' => OrderStatus::Open,
                    'source' => OrderSource::Digital,
                    'currency' => $profile->base_currency,
                    'created_by' => null,
                    ...$profile->serviceChargeSnapshot(),
                ]);
            }

            $order->update([
                'source' => OrderSource::Digital,
                'digital_status' => $direct ? DigitalOrderStatus::Confirmed : DigitalOrderStatus::PendingConfirmation,
                'digital_reference' => $reference,
            ]);

            foreach ($lines as $line) {
                $this->orders->addItem(
                    $order,
                    $line['product'],
                    (string) $line['quantity'],
                    collect($line['modifiers'])->flatten()->all(),
                    $line['observation'],
                    null,
                    $locale,
                );
            }

            if ($direct) {
                app(KitchenService::class)->send($order, null);
            }

            $this->cart->clear($customer);
            $this->events->recordOrder($order);

            return $order->refresh();
        });
    }

    public function confirm(Order $order): Order
    {
        if ($order->digital_status !== DigitalOrderStatus::PendingConfirmation) {
            return $order;
        }

        return DB::transaction(function () use ($order): Order {
            $order->update(['digital_status' => DigitalOrderStatus::Confirmed]);
            app(KitchenService::class)->send($order, auth()->user());
            $this->events->recordConfirmation($order);

            return $order->refresh();
        });
    }
}
