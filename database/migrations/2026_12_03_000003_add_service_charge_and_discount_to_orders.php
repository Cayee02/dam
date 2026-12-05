<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * El cargo por servicio se guarda como snapshot en el pedido (tipo,
     * valor y etiqueta vigentes al abrir la mesa/pedido), igual que el
     * precio de cada línea: si el administrador cambia la configuración
     * después, los pedidos ya abiertos no se alteran.
     *
     * El descuento es manual, uno por pedido, y sólo se puede aplicar o
     * quitar mientras no haya pagos confirmados (se valida en el servicio).
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->string('service_charge_type', 20)->nullable()->after('split_mode');
            $table->decimal('service_charge_value', 18, 4)->nullable()->after('service_charge_type');
            $table->string('service_charge_label', 60)->nullable()->after('service_charge_value');

            $table->string('discount_type', 20)->nullable()->after('service_charge_label');
            $table->decimal('discount_value', 18, 4)->nullable()->after('discount_type');
            $table->string('discount_reason', 255)->nullable()->after('discount_value');
            $table->foreignId('discount_applied_by')->nullable()->after('discount_reason')->constrained('users')->nullOnDelete();
            $table->timestamp('discount_applied_at')->nullable()->after('discount_applied_by');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('discount_applied_by');
            $table->dropColumn([
                'service_charge_type',
                'service_charge_value',
                'service_charge_label',
                'discount_type',
                'discount_value',
                'discount_reason',
                'discount_applied_at',
            ]);
        });
    }
};
