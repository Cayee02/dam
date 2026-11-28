<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('digital_events', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 30);
            $table->foreignId('dining_table_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('table_qr_code_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('customer_session_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('service_request_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->index(['type', 'occurred_at']);
            $table->index(['dining_table_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('digital_events');
    }
};
