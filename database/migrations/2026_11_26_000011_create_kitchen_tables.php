<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kitchen_stations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 20)->unique();
            $table->boolean('is_active')->default(true);
            $table->boolean('print_enabled')->default(true);
            $table->string('paper_size', 5)->default('80');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });

        Schema::create('kitchen_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('kitchen_station_id')->constrained()->restrictOnDelete();
            $table->string('code', 30);
            $table->string('status', 20)->default('pending');
            $table->string('print_status', 20)->default('pending');
            $table->text('print_error')->nullable();
            $table->unsignedSmallInteger('reprint_count')->default(0);
            $table->timestamp('printed_at')->nullable();
            $table->timestamp('sent_at');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['order_id', 'kitchen_station_id', 'code']);
            $table->index(['status', 'sent_at']);
            $table->index('kitchen_station_id');
        });

        Schema::create('kitchen_ticket_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kitchen_ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_item_id')->constrained()->cascadeOnDelete();
            $table->decimal('quantity', 18, 4);
            $table->string('product_name');
            $table->text('modifiers_snapshot')->nullable();
            $table->text('observation')->nullable();
            $table->timestamps();

            $table->unique(['kitchen_ticket_id', 'order_item_id']);
            $table->index('kitchen_ticket_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kitchen_ticket_items');
        Schema::dropIfExists('kitchen_tickets');
        Schema::dropIfExists('kitchen_stations');
    }
};
