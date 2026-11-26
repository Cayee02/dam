<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->unsignedSmallInteger('assigned_to')->nullable()->after('observation');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('split_mode', 20)->default('none')->after('currency');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('split_mode');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('assigned_to');
        });
    }
};
