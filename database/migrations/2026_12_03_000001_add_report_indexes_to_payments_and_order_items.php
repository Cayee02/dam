<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Los reportes de ventas filtran por fecha y producto fuera del índice
     * compuesto (order_id, status, added_at) de order_items; sin estos
     * índices, un rango de fechas en un restaurante con mucho historial
     * termina escaneando la tabla completa.
     */
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->index('confirmed_at');
        });

        Schema::table('order_items', function (Blueprint $table): void {
            $table->index(['product_id', 'added_at']);
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropIndex(['confirmed_at']);
        });

        Schema::table('order_items', function (Blueprint $table): void {
            $table->dropIndex(['product_id', 'added_at']);
        });
    }
};
