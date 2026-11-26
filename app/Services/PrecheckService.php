<?php

namespace App\Services;

use App\Enums\AuditEvent;
use App\Models\Order;
use App\Models\Precheck;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PrecheckService
{
    public function generate(Order $order, User $user): Precheck
    {
        return DB::transaction(function () use ($order, $user): Precheck {
            $sequence = Precheck::query()->where('order_id', $order->id)->count() + 1;

            $precheck = Precheck::query()->create([
                'order_id' => $order->id,
                'code' => 'PRE-'.str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
                'reprint_count' => 0,
                'printed_at' => now(),
                'created_by' => $user->id,
            ]);

            app(AuditLogger::class)->log(
                AuditEvent::PrecheckCreated,
                $precheck,
                actor: $user,
                description: 'Pre-check generated: '.$precheck->code,
            );

            return $precheck;
        });
    }

    public function reprint(Precheck $precheck, User $user): Precheck
    {
        $precheck->increment('reprint_count');

        app(AuditLogger::class)->log(
            AuditEvent::PrecheckReprinted,
            $precheck,
            actor: $user,
            description: 'Pre-check reprinted: '.$precheck->code,
        );

        return $precheck->refresh();
    }
}
