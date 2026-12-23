<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinical_entries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('facility_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('branch_id');
            $table->foreignUuid('visit_id');
            $table->foreignUuid('patient_id');
            $table->string('category', 30);
            $table->text('body');
            $table->uuid('recorded_by');
            $table->uuid('removed_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign(['facility_id', 'branch_id'])
                ->references(['facility_id', 'id'])->on('branches')->restrictOnDelete();
            $table->foreign(['facility_id', 'visit_id'])
                ->references(['facility_id', 'id'])->on('visits')->restrictOnDelete();
            $table->foreign(['facility_id', 'patient_id'])
                ->references(['facility_id', 'id'])->on('patients')->restrictOnDelete();
            $table->index(['facility_id', 'patient_id', 'category']);
            $table->index(['facility_id', 'visit_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinical_entries');
    }
};
