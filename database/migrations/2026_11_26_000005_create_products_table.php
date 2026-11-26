<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('price', 18, 4);
            $table->char('currency', 3)->default('PYG');
            $table->decimal('cost', 18, 4)->nullable();
            $table->decimal('stock_quantity', 18, 4)->nullable();
            $table->string('unit', 30)->nullable();
            $table->boolean('track_inventory')->default(false);
            $table->boolean('is_available')->default(true);
            $table->string('image_path')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['category_id', 'is_available', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
