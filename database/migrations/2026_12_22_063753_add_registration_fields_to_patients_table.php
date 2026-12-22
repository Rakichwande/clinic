<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->string('surname')->nullable();
            $table->string('other_names')->nullable();
            $table->string('id_type', 30)->nullable();
            $table->string('phone_alt', 50)->nullable();
            $table->string('nationality', 100)->nullable();
            $table->string('town')->nullable();
            $table->string('occupation')->nullable();
            $table->string('next_of_kin_name')->nullable();
            $table->string('next_of_kin_phone', 50)->nullable();
            $table->string('next_of_kin_relationship', 100)->nullable();
            $table->text('notes')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->dropColumn([
                'surname',
                'other_names',
                'id_type',
                'phone_alt',
                'nationality',
                'town',
                'occupation',
                'next_of_kin_name',
                'next_of_kin_phone',
                'next_of_kin_relationship',
                'notes',
            ]);
        });
    }
};
