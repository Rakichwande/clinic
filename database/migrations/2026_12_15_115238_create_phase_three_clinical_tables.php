<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('vitals')) {
            Schema::create('vitals', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('facility_id')->constrained()->restrictOnDelete();
                $table->foreignUuid('branch_id');
                $table->foreignUuid('visit_id');
                $table->foreignUuid('patient_id');
                $table->uuid('recorded_by')->nullable();
                $table->unsignedSmallInteger('age_years')->nullable();
                $table->decimal('temperature_c', 4, 1)->nullable();
                $table->unsignedSmallInteger('pulse_rate')->nullable();
                $table->unsignedSmallInteger('respiratory_rate')->nullable();
                $table->unsignedSmallInteger('systolic_bp')->nullable();
                $table->unsignedSmallInteger('diastolic_bp')->nullable();
                $table->unsignedSmallInteger('oxygen_saturation')->nullable();
                $table->decimal('weight_kg', 5, 2)->nullable();
                $table->decimal('height_cm', 5, 2)->nullable();
                $table->unsignedTinyInteger('pain_score')->nullable();
                $table->json('abnormal_flags')->nullable();
                $table->text('notes')->nullable();
                $table->timestamp('recorded_at');
                $table->timestamps();

                $table->foreign(['facility_id', 'branch_id'])
                    ->references(['facility_id', 'id'])
                    ->on('branches')
                    ->restrictOnDelete();
                $table->foreign(['facility_id', 'visit_id'])
                    ->references(['facility_id', 'id'])
                    ->on('visits')
                    ->restrictOnDelete();
                $table->foreign(['facility_id', 'patient_id'])
                    ->references(['facility_id', 'id'])
                    ->on('patients')
                    ->restrictOnDelete();
                $table->unique(['facility_id', 'id']);
                $table->index(['facility_id', 'visit_id', 'recorded_at']);
            });
        }

        if (! Schema::hasTable('consultations')) {
            Schema::create('consultations', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('facility_id')->constrained()->restrictOnDelete();
                $table->foreignUuid('branch_id');
                $table->foreignUuid('visit_id');
                $table->foreignUuid('patient_id');
                $table->uuid('clinician_id');
                $table->text('chief_complaint')->nullable();
                $table->text('history')->nullable();
                $table->text('examination')->nullable();
                $table->text('assessment')->nullable();
                $table->text('plan')->nullable();
                $table->timestamp('recorded_at');
                $table->timestamps();

                $table->foreign(['facility_id', 'branch_id'])
                    ->references(['facility_id', 'id'])
                    ->on('branches')
                    ->restrictOnDelete();
                $table->foreign(['facility_id', 'visit_id'])
                    ->references(['facility_id', 'id'])
                    ->on('visits')
                    ->restrictOnDelete();
                $table->foreign(['facility_id', 'patient_id'])
                    ->references(['facility_id', 'id'])
                    ->on('patients')
                    ->restrictOnDelete();
                $table->unique(['facility_id', 'id']);
                $table->index(['facility_id', 'visit_id', 'recorded_at']);
            });
        }

        if (! Schema::hasTable('diagnoses')) {
            Schema::create('diagnoses', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('facility_id')->constrained()->restrictOnDelete();
                $table->foreignUuid('visit_id');
                $table->foreignUuid('consultation_id')->nullable();
                $table->string('icd_code')->nullable();
                $table->text('diagnosis');
                $table->string('type', 20)->default('provisional');
                $table->timestamp('recorded_at');
                $table->timestamps();

                $table->foreign(['facility_id', 'visit_id'])
                    ->references(['facility_id', 'id'])
                    ->on('visits')
                    ->restrictOnDelete();
                $table->foreign(['facility_id', 'consultation_id'])
                    ->references(['facility_id', 'id'])
                    ->on('consultations')
                    ->restrictOnDelete();
                $table->unique(['facility_id', 'id']);
                $table->index(['facility_id', 'visit_id', 'type']);
            });
        }

        if (! Schema::hasTable('orders')) {
            Schema::create('orders', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('facility_id')->constrained()->restrictOnDelete();
                $table->foreignUuid('branch_id');
                $table->foreignUuid('visit_id');
                $table->foreignUuid('patient_id');
                $table->foreignUuid('service_id');
                $table->uuid('ordered_by');
                $table->string('status', 30)->default('ordered');
                $table->text('clinical_notes')->nullable();
                $table->timestamp('ordered_at');
                $table->timestamps();

                $table->foreign(['facility_id', 'branch_id'])
                    ->references(['facility_id', 'id'])
                    ->on('branches')
                    ->restrictOnDelete();
                $table->foreign(['facility_id', 'visit_id'])
                    ->references(['facility_id', 'id'])
                    ->on('visits')
                    ->restrictOnDelete();
                $table->foreign(['facility_id', 'patient_id'])
                    ->references(['facility_id', 'id'])
                    ->on('patients')
                    ->restrictOnDelete();
                $table->foreign(['facility_id', 'service_id'])
                    ->references(['facility_id', 'id'])
                    ->on('services')
                    ->restrictOnDelete();
                $table->unique(['facility_id', 'id']);
                $table->index(['facility_id', 'branch_id', 'status', 'ordered_at']);
                $table->index(['facility_id', 'visit_id', 'status']);
            });
        }

        if (! Schema::hasTable('products')) {
            Schema::create('products', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('facility_id')->constrained()->restrictOnDelete();
                $table->string('code');
                $table->string('name');
                $table->string('generic_name')->nullable();
                $table->string('dosage_form', 50)->nullable();
                $table->string('strength')->nullable();
                $table->string('unit', 30)->default('unit');
                $table->decimal('reorder_level', 12, 3)->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['facility_id', 'id']);
                $table->unique(['facility_id', 'code']);
                $table->index(['facility_id', 'name']);
            });
        }

        if (! Schema::hasTable('batches')) {
            Schema::create('batches', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('facility_id')->constrained()->restrictOnDelete();
                $table->foreignUuid('product_id');
                $table->string('batch_number');
                $table->date('expiry_date');
                $table->decimal('quantity_on_hand', 12, 3)->default(0);
                $table->decimal('unit_cost', 12, 2)->nullable();
                $table->timestamps();

                $table->foreign(['facility_id', 'product_id'])
                    ->references(['facility_id', 'id'])
                    ->on('products')
                    ->restrictOnDelete();
                $table->unique(['facility_id', 'id']);
                $table->unique(['facility_id', 'product_id', 'batch_number']);
                $table->index(['facility_id', 'expiry_date', 'quantity_on_hand']);
            });
        }

        if (! Schema::hasTable('prescriptions')) {
            Schema::create('prescriptions', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('facility_id')->constrained()->restrictOnDelete();
                $table->foreignUuid('branch_id');
                $table->foreignUuid('visit_id');
                $table->foreignUuid('patient_id');
                $table->uuid('prescriber_id');
                $table->foreignUuid('product_id')->nullable();
                $table->string('external_name')->nullable();
                $table->string('dose')->nullable();
                $table->string('route', 50)->nullable();
                $table->string('frequency')->nullable();
                $table->string('duration')->nullable();
                $table->decimal('quantity', 12, 3)->nullable();
                $table->text('instructions')->nullable();
                $table->string('status', 30)->default('prescribed');
                $table->timestamp('prescribed_at');
                $table->timestamps();

                $table->foreign(['facility_id', 'branch_id'])
                    ->references(['facility_id', 'id'])
                    ->on('branches')
                    ->restrictOnDelete();
                $table->foreign(['facility_id', 'visit_id'])
                    ->references(['facility_id', 'id'])
                    ->on('visits')
                    ->restrictOnDelete();
                $table->foreign(['facility_id', 'patient_id'])
                    ->references(['facility_id', 'id'])
                    ->on('patients')
                    ->restrictOnDelete();
                $table->foreign(['facility_id', 'product_id'])
                    ->references(['facility_id', 'id'])
                    ->on('products')
                    ->restrictOnDelete();
                $table->unique(['facility_id', 'id']);
                $table->index(['facility_id', 'visit_id', 'status']);
                $table->index(['facility_id', 'product_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('prescriptions');
        Schema::dropIfExists('batches');
        Schema::dropIfExists('products');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('diagnoses');
        Schema::dropIfExists('consultations');
        Schema::dropIfExists('vitals');
    }
};
