<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('restaurant_profiles', function (Blueprint $table): void {
            $table->json('sales_print_settings')->nullable()->after('toast_duration');
        });
    }

    public function down(): void
    {
        Schema::table('restaurant_profiles', function (Blueprint $table): void {
            $table->dropColumn('sales_print_settings');
        });
    }
};
