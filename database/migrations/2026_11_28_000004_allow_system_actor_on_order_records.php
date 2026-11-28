<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            'order_items' => 'added_by',
            'order_events' => 'created_by',
            'stock_movements' => 'created_by',
            'kitchen_tickets' => 'created_by',
        ] as $tableName => $column) {
            Schema::table($tableName, function (Blueprint $table) use ($column): void {
                $table->dropForeign([$column]);
                $table->unsignedBigInteger($column)->nullable()->change();
                $table->foreign($column)->references('id')->on('users')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        // No se revierte: los pedidos digitales pueden haber dejado filas sin actor humano.
    }
};
