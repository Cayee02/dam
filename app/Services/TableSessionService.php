<?php

namespace App\Services;

use App\Enums\AuditEvent;
use App\Enums\OrderStatus;
use App\Enums\TableSessionStatus;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\RestaurantProfile;
use App\Models\TableSession;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class TableSessionService
{
    public function open(
        DiningTable $table,
        int $guests,
        User $user,
        bool $overCapacityConfirmed = false,
        ?string $notes = null,
    ): TableSession {
        if ($guests < 1) {
            throw new RuntimeException(__('dining.errors.guests_required'));
        }

        if (! $table->is_active) {
            throw new RuntimeException(__('dining.errors.table_inactive'));
        }

        if ($guests > $table->capacity && ! $overCapacityConfirmed) {
            throw new RuntimeException(__('dining.errors.over_capacity', [
                'capacity' => $table->capacity,
            ]));
        }

        return DB::transaction(function () use ($table, $guests, $user, $notes): TableSession {
            $locked = DiningTable::query()->whereKey($table->id)->lockForUpdate()->firstOrFail();

            if ($locked->activeSession()->exists()) {
                throw new RuntimeException(__('dining.errors.table_busy', ['name' => $locked->name]));
            }

            $session = TableSession::query()->create([
                'dining_table_id' => $locked->id,
                'guest_count' => $guests,
                'status' => TableSessionStatus::Open,
                'notes' => $notes ?: null,
                'opened_by' => $user->id,
                'opened_at' => now(),
            ]);

            $profile = RestaurantProfile::current();

            Order::query()->create([
                'table_session_id' => $session->id,
                'status' => OrderStatus::Open,
                'currency' => $profile->base_currency,
                'created_by' => $user->id,
                ...$profile->serviceChargeSnapshot(),
            ]);

            app(AuditLogger::class)->log(
                AuditEvent::TableOpened,
                $session,
                newValues: [
                    'table' => $locked->name,
                    'guests' => $guests,
                ],
                actor: $user,
                description: 'Table opened: '.$locked->name.' ('.$guests.' guests)',
            );

            return $session->load('table');
        });
    }

    public function transfer(TableSession $session, DiningTable $target, User $user): TableSession
    {
        if (! $session->status->isActive()) {
            throw new RuntimeException(__('dining.errors.session_closed'));
        }

        if ($target->id === $session->dining_table_id) {
            throw new RuntimeException(__('dining.errors.same_table'));
        }

        return DB::transaction(function () use ($session, $target, $user): TableSession {
            $lockedTarget = DiningTable::query()->whereKey($target->id)->lockForUpdate()->firstOrFail();

            if (! $lockedTarget->is_active || $lockedTarget->activeSession()->exists()) {
                throw new RuntimeException(__('dining.errors.table_busy', ['name' => $lockedTarget->name]));
            }

            $oldTable = $session->table;
            $session->update(['dining_table_id' => $lockedTarget->id]);

            app(AuditLogger::class)->log(
                AuditEvent::TableTransferred,
                $session,
                ['table' => $oldTable->name],
                ['table' => $lockedTarget->name],
                actor: $user,
                description: 'Table transferred: '.$oldTable->name.' → '.$lockedTarget->name,
            );

            return $session->load('table');
        });
    }

    public function merge(TableSession $source, TableSession $target, User $user): TableSession
    {
        if (! $source->status->isActive() || ! $target->status->isActive()) {
            throw new RuntimeException(__('dining.errors.session_closed'));
        }

        if ($source->id === $target->id) {
            throw new RuntimeException(__('dining.errors.same_session'));
        }

        return DB::transaction(function () use ($source, $target, $user): TableSession {
            $lockedSource = TableSession::query()->whereKey($source->id)->lockForUpdate()->firstOrFail();
            $lockedTarget = TableSession::query()->whereKey($target->id)->lockForUpdate()->firstOrFail();

            $sourceOrder = $lockedSource->activeOrders()->first();
            $targetOrder = $lockedTarget->activeOrders()->first();

            if (! $targetOrder) {
                $profile = RestaurantProfile::current();

                $targetOrder = Order::query()->create([
                    'table_session_id' => $lockedTarget->id,
                    'status' => OrderStatus::Open,
                    'currency' => $profile->base_currency,
                    'created_by' => $user->id,
                    ...$profile->serviceChargeSnapshot(),
                ]);
            }

            if ($sourceOrder) {
                $sourceOrder->items()->update(['order_id' => $targetOrder->id]);
                $sourceOrder->update(['status' => OrderStatus::Closed]);
            }

            $targetGuests = $lockedTarget->guest_count;
            $sourceGuests = $lockedSource->guest_count;

            $lockedTarget->update([
                'guest_count' => $targetGuests + $sourceGuests,
            ]);

            $sourceName = $lockedSource->table->name;
            $targetName = $lockedTarget->table->name;

            $lockedSource->update([
                'status' => TableSessionStatus::Closed,
                'closed_by' => $user->id,
                'closed_at' => now(),
            ]);

            app(AuditLogger::class)->log(
                AuditEvent::TableMerged,
                $lockedTarget,
                ['guests' => $targetGuests],
                ['guests' => $targetGuests + $sourceGuests],
                actor: $user,
                description: 'Tables merged: '.$sourceName.' → '.$targetName,
            );

            return $lockedTarget->load(['table', 'orders']);
        });
    }

    public function requestBill(TableSession $session, User $user): TableSession
    {
        if (! $session->status->isActive()) {
            throw new RuntimeException(__('dining.errors.session_closed'));
        }

        $old = $session->status;
        $session->update(['status' => TableSessionStatus::BillRequested]);

        app(AuditLogger::class)->log(
            AuditEvent::BillRequested,
            $session,
            ['status' => $old->value],
            ['status' => TableSessionStatus::BillRequested->value],
            actor: $user,
        );

        return $session->refresh();
    }

    public function cancelBillRequest(TableSession $session, User $user): TableSession
    {
        if ($session->status !== TableSessionStatus::BillRequested) {
            return $session;
        }

        $session->update(['status' => TableSessionStatus::Open]);

        app(AuditLogger::class)->log(
            AuditEvent::BillRequestCancelled,
            $session,
            ['status' => TableSessionStatus::BillRequested->value],
            ['status' => TableSessionStatus::Open->value],
            actor: $user,
        );

        return $session->refresh();
    }

    public function close(TableSession $session, User $user): TableSession
    {
        if (! $session->status->isActive()) {
            throw new RuntimeException(__('dining.errors.session_closed'));
        }

        $order = $session->activeOrders()->with(['items.modifiers', 'payments.refunds'])->first();

        if ($order
            && $order->items->contains(fn ($item) => ! $item->status->isCancelled())
            && BigDecimal::of($order->balance())->compareTo(BigDecimal::zero()) > 0
        ) {
            throw new RuntimeException(__('dining.errors.has_balance'));
        }

        $name = $session->table->name;

        return DB::transaction(function () use ($session, $order, $user, $name): TableSession {
            $session->update([
                'status' => TableSessionStatus::Closed,
                'closed_by' => $user->id,
                'closed_at' => now(),
            ]);

            $order?->update(['status' => OrderStatus::Closed]);

            app(AuditLogger::class)->log(
                AuditEvent::TableClosed,
                $session,
                ['status' => TableSessionStatus::Open->value],
                ['status' => TableSessionStatus::Closed->value],
                actor: $user,
                description: 'Table closed: '.$name,
            );

            return $session->refresh();
        });
    }
}
