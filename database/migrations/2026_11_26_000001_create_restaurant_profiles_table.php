<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restaurant_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('commercial_name');
            $table->string('tagline')->nullable();
            $table->string('legal_name')->nullable();
            $table->string('tax_id', 40)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('country', 100)->nullable();
            $table->string('logo_path')->nullable();
            $table->string('primary_color', 7)->default('#B83A2D');
            $table->string('secondary_color', 7)->default('#24564E');
            $table->string('accent_color', 7)->default('#D9A441');
            $table->string('base_currency', 3)->default('PYG');
            $table->string('default_locale', 5)->default('es');
            $table->string('timezone', 64)->default('America/Asuncion');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_profiles');
    }
};
