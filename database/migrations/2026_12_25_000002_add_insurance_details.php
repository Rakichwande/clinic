<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_memberships', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('facility_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('patient_id');
            $table->foreignUuid('payer_id');
            $table->string('member_number', 100);
            $table->timestamps();
            $table->unique(['facility_id', 'patient_id', 'payer_id']);
            $table->foreign(['facility_id', 'patient_id'])->references(['facility_id', 'id'])->on('patients')->restrictOnDelete();
            $table->foreign(['facility_id', 'payer_id'])->references(['facility_id', 'id'])->on('payers')->restrictOnDelete();
        });

        // Copies taken at the time, so later changes never rewrite old records.
        Schema::table('visits', fn (Blueprint $table) => $table->string('member_number', 100)->nullable());
        Schema::table('invoices', function (Blueprint $table) {
            $table->string('member_number', 100)->nullable();
            $table->string('claim_id', 100)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('invoices', fn (Blueprint $table) => $table->dropColumn(['member_number', 'claim_id']));
        Schema::table('visits', fn (Blueprint $table) => $table->dropColumn('member_number'));
        Schema::dropIfExists('patient_memberships');
    }
};
