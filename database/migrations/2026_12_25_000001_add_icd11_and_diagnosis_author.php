<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Reference data shared by every facility, loaded with `php artisan icd:import`.
        Schema::create('icd11_codes', function (Blueprint $table) {
            $table->string('code', 20)->primary();
            $table->string('title', 500);
            $table->string('chapter', 4);
        });

        Schema::table('diagnoses', function (Blueprint $table) {
            $table->uuid('recorded_by')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('diagnoses', function (Blueprint $table) {
            $table->dropColumn('recorded_by');
        });
        Schema::dropIfExists('icd11_codes');
    }
};
