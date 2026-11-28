<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('table_qr_code_id')->constrained()->cascadeOnDelete();
            $table->string('visitor_token', 64)->unique();
            $table->string('locale', 5)->default('es');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();

            $table->index(['table_qr_code_id', 'last_seen_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_sessions');
    }
};
