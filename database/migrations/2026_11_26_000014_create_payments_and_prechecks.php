<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_method_id')->constrained()->restrictOnDelete();
            $table->foreignId('cash_session_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 18, 4);
            $table->char('currency', 3);
            $table->decimal('exchange_rate', 18, 8)->default(1);
            $table->decimal('amount_base', 18, 4);
            $table->string('reference')->nullable();
            $table->decimal('received_amount', 18, 4)->nullable();
            $table->decimal('change_amount', 18, 4)->nullable();
            $table->unsignedSmallInteger('guest_number')->nullable();
            $table->string('status', 20)->default('confirmed');
            $table->string('idempotency_key', 80)->nullable()->unique();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'status']);
            $table->index('cash_session_id');
        });

        Schema::create('prechecks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('code', 30);
            $table->unsignedSmallInteger('reprint_count')->default(0);
            $table->timestamp('printed_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['order_id', 'code']);
        });

        Schema::create('order_splits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('guest_number')->nullable();
            $table->string('label', 60)->nullable();
            $table->decimal('amount', 18, 4);
            $table->string('mode', 20)->default('manual');
            $table->timestamps();

            $table->index(['order_id', 'mode']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_splits');
        Schema::dropIfExists('prechecks');
        Schema::dropIfExists('payments');
    }
};
