<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->string('source', 20)->default('pos')->after('status');
            $table->string('digital_status', 30)->nullable()->after('source');
            $table->string('digital_reference', 64)->nullable()->unique();
            $table->index(['source', 'digital_status']);
        });

        Schema::table('restaurant_profiles', function (Blueprint $table): void {
            $table->json('smart_dining_settings')->nullable()->after('sales_print_settings');
        });
    }

    public function down(): void
    {
        Schema::table('restaurant_profiles', function (Blueprint $table): void {
            $table->dropColumn('smart_dining_settings');
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropIndex(['source', 'digital_status']);
            $table->dropColumn(['digital_status', 'source']);
        });
    }
};
