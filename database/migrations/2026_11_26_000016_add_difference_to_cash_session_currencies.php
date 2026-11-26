<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cash_session_currencies', function (Blueprint $table) {
            $table->decimal('difference', 18, 4)->nullable()->after('counted_amount');
        });
    }

    public function down(): void
    {
        Schema::table('cash_session_currencies', function (Blueprint $table) {
            $table->dropColumn('difference');
        });
    }
};
