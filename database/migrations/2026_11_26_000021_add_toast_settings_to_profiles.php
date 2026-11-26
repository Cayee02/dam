<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('restaurant_profiles', function (Blueprint $table) {
            $table->boolean('toast_enabled')->default(true)->after('inventory_enabled');
            $table->string('toast_position', 20)->default('top-right')->after('toast_enabled');
            $table->unsignedInteger('toast_duration')->default(4000)->after('toast_position');
        });
    }

    public function down(): void
    {
        Schema::table('restaurant_profiles', function (Blueprint $table) {
            $table->dropColumn(['toast_enabled', 'toast_position', 'toast_duration']);
        });
    }
};
