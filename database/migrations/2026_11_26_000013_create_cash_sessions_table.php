<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('status', 20)->default('open');
            $table->foreignId('opened_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('opened_at');
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['status', 'opened_at']);
        });

        Schema::create('cash_session_currencies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_session_id')->constrained()->cascadeOnDelete();
            $table->char('currency', 3);
            $table->decimal('opening_amount', 18, 4)->default(0);
            $table->decimal('counted_amount', 18, 4)->nullable();
            $table->timestamps();

            $table->unique(['cash_session_id', 'currency']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_session_currencies');
        Schema::dropIfExists('cash_sessions');
    }
};
