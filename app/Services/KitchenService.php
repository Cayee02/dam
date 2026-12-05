<?php

namespace App\Services;

use App\Enums\AuditEvent;
use App\Enums\KitchenTicketStatus;
use App\Enums\OrderItemStatus;
use App\Enums\PrinterKind;
use App\Enums\PrintStatus;
use App\Models\KitchenStation;
use App\Models\KitchenTicket;
use App\Models\KitchenTicketItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class KitchenService
{
    /**
     * Envía solo las líneas nuevas, agrupadas por estación.
     */
    public function send(Order $order, ?User $user): int
    {
        $ticketIds = DB::transaction(function () use ($order, $user): array {
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            $items = $lockedOrder->items()
                ->with(['product', 'modifiers'])
                ->where('status', OrderItemStatus::Draft->value)
                ->orderBy('added_at')
                ->get();

            if ($items->isEmpty()) {
                throw new RuntimeException(__('kitchen.errors.no_draft_items'));
            }

            $defaultStationId = KitchenStation::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->value('id');

            $groups = $items->groupBy(function (OrderItem $item) use ($defaultStationId): int {
                return (int) ($item->product?->kitchen_station_id ?: $defaultStationId);
            });

            if ($groups->keys()->contains(0)) {
                throw new RuntimeException(__('kitchen.errors.no_station'));
            }

            $createdTicketIds = [];

            foreach ($groups as $stationId => $stationItems) {
                $station = KitchenStation::query()->findOrFail($stationId);

                $sequence = KitchenTicket::query()
                    ->where('order_id', $lockedOrder->id)
                    ->where('kitchen_station_id', $station->id)
                    ->count() + 1;

                $ticket = KitchenTicket::query()->create([
                    'order_id' => $lockedOrder->id,
                    'kitchen_station_id' => $station->id,
                    'code' => $station->code.'-'.str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
                    'status' => KitchenTicketStatus::Pending,
                    'print_status' => PrintStatus::Pending,
                    'sent_at' => now(),
                    'created_by' => $user?->id,
                ]);

                /** @var OrderItem $item */
                foreach ($stationItems as $item) {
                    KitchenTicketItem::query()->create([
                        'kitchen_ticket_id' => $ticket->id,
                        'order_item_id' => $item->id,
                        'quantity' => $item->quantity,
                        'product_name' => $item->product_name,
                        'menu_code' => $item->menu_code,
                        'modifiers_snapshot' => json_encode(
                            $item->modifiers->map(fn ($modifier) => [
                                'id' => $modifier->modifier_id,
                                'name' => $modifier->modifier_name,
                                'adjustment' => $modifier->price_adjustment,
                            ])->values()->all(),
                            JSON_UNESCAPED_UNICODE,
                        ) ?: null,
                        'observation' => $item->observation,
                    ]);

                    $item->update([
                        'status' => OrderItemStatus::Sent,
                        'sent_at' => now(),
                    ]);

                    app(InventoryService::class)->registerSale($item->refresh(), $user);
                }

                // La impresión se encola fuera de esta transacción: el pedido
                // y la comanda quedan registrados aunque la impresora falle
                // o tarde en responder.
                $createdTicketIds[] = $ticket->id;

                app(AuditLogger::class)->log(
                    AuditEvent::KitchenTicketCreated,
                    $ticket,
                    actor: $user,
                    description: 'Kitchen ticket '.$ticket->code.' ('.$station->name.')',
                );
            }

            return $createdTicketIds;
        });

        foreach (KitchenTicket::query()->whereIn('id', $ticketIds)->get() as $ticket) {
            $this->dispatchToPrinter($ticket, false);
        }

        return count($ticketIds);
    }

    public function advance(KitchenTicket $ticket, KitchenTicketStatus $target, User $user): KitchenTicket
    {
        $nextStatus = match ($ticket->status) {
            KitchenTicketStatus::Pending => KitchenTicketStatus::Preparing,
            KitchenTicketStatus::Preparing => KitchenTicketStatus::Ready,
            KitchenTicketStatus::Ready => KitchenTicketStatus::Delivered,
            default => null,
        };

        if ($nextStatus !== $target || $nextStatus === null) {
            throw new RuntimeException(__('kitchen.errors.invalid_transition'));
        }

        $itemStatus = match ($target) {
            KitchenTicketStatus::Preparing => OrderItemStatus::Preparing,
            KitchenTicketStatus::Ready => OrderItemStatus::Ready,
            KitchenTicketStatus::Delivered => OrderItemStatus::Served,
            default => null,
        };

        DB::transaction(function () use ($ticket, $target, $itemStatus, $user): void {
            $old = $ticket->status;
            $ticket->update(['status' => $target]);

            if ($itemStatus) {
                $ticket->items()->with('orderItem')->get()->each(function ($ticketItem) use ($itemStatus): void {
                    $ticketItem->orderItem?->update(['status' => $itemStatus]);
                });
            }

            app(AuditLogger::class)->log(
                AuditEvent::KitchenTicketStatusChanged,
                $ticket,
                ['status' => $old->value],
                ['status' => $target->value],
                actor: $user,
                description: 'Kitchen ticket '.$ticket->code.' → '.$target->value,
            );
        });

        return $ticket->refresh();
    }

    public function reprint(KitchenTicket $ticket, User $user): KitchenTicket
    {
        DB::transaction(function () use ($ticket, $user): void {
            $ticket->increment('reprint_count');
            $ticket->update([
                'print_status' => PrintStatus::Pending,
                'printed_at' => null,
                'print_error' => null,
            ]);

            app(AuditLogger::class)->log(
                AuditEvent::KitchenTicketReprinted,
                $ticket,
                actor: $user,
                description: 'Kitchen ticket reprinted: '.$ticket->code,
            );
        });

        // La reimpresión también sale directo a la impresora, marcada como COPIA.
        $this->dispatchToPrinter($ticket->refresh(), true);

        return $ticket->refresh();
    }

    /**
     * Encola la comanda en la impresora de cocina de su estación.
     * Usa los snapshots del ticket, de modo que el original y la copia son idénticos.
     */
    public function dispatchToPrinter(KitchenTicket $ticket, bool $copy): int
    {
        $ticket->load(['order.session.table', 'items.orderItem.product.translations']);
        $texts = app(PrintTextService::class);

        return app(PrintService::class)->enqueue(
            'kitchen',
            $ticket->id,
            [
                'code' => $ticket->code,
                'copy' => $copy,
                'table' => $ticket->order?->session?->table?->name,
                'guests' => $ticket->order?->session?->guest_count,
                'time' => ($ticket->sent_at ?? now())->translatedFormat('d/m H:i'),
                'items' => $ticket->items->map(fn (KitchenTicketItem $item): array => [
                    'quantity' => $item->quantity,
                    'name' => $texts->product($item),
                    'menu_code' => $item->menu_code,
                    'note' => $item->observation,
                ])->values()->all(),
            ],
            PrinterKind::Kitchen,
            $ticket->kitchen_station_id,
        );
    }

    public function confirmPrint(KitchenTicket $ticket, User $user): KitchenTicket
    {
        $ticket->update([
            'print_status' => PrintStatus::Printed,
            'printed_at' => now(),
            'print_error' => null,
        ]);

        app(AuditLogger::class)->log(
            AuditEvent::KitchenPrintConfirmed,
            $ticket,
            actor: $user,
            description: 'Print confirmed: '.$ticket->code,
        );

        return $ticket->refresh();
    }

    public function failPrint(KitchenTicket $ticket, ?string $error, User $user): KitchenTicket
    {
        $ticket->update([
            'print_status' => PrintStatus::Failed,
            'print_error' => $error ?: __('kitchen.print_status.failed'),
        ]);

        app(AuditLogger::class)->log(
            AuditEvent::KitchenPrintFailed,
            $ticket,
            actor: $user,
            description: 'Print failed: '.$ticket->code,
        );

        return $ticket->refresh();
    }
}
