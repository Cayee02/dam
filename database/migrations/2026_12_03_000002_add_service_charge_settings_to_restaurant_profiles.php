<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('restaurant_profiles', function (Blueprint $table): void {
            $table->json('service_charge_settings')->nullable()->after('smart_dining_settings');
        });
    }

    public function down(): void
    {
        Schema::table('restaurant_profiles', function (Blueprint $table): void {
            $table->dropColumn('service_charge_settings');
        });
    }
};
