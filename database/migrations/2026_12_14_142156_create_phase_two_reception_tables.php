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
        if (! Schema::hasIndex('branches', ['facility_id', 'id'], 'unique')) {
            Schema::table('branches', function (Blueprint $table) {
                $table->unique(['facility_id', 'id']);
            });
        }

        if (! Schema::hasTable('patients')) {
            Schema::create('patients', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('facility_id')->constrained()->restrictOnDelete();
                $table->foreignUuid('branch_id');
                $table->string('patient_number');
                $table->string('name');
                $table->string('sex', 20)->nullable();
                $table->string('national_id')->nullable();
                $table->date('date_of_birth')->nullable();
                $table->unsignedSmallInteger('age_years')->nullable();
                $table->boolean('age_estimated')->default(false);
                $table->string('phone')->nullable();
                $table->text('address')->nullable();
                $table->timestamps();
            });
        }

        Schema::table('patients', function (Blueprint $table) {
            if (! Schema::hasForeignKey('patients', ['facility_id', 'branch_id'])) {
                $table->foreign(['facility_id', 'branch_id'])
                    ->references(['facility_id', 'id'])
                    ->on('branches')
                    ->restrictOnDelete();
            }

            if (! Schema::hasIndex('patients', ['facility_id', 'id'], 'unique')) {
                $table->unique(['facility_id', 'id']);
            }

            if (! Schema::hasIndex('patients', ['facility_id', 'patient_number'], 'unique')) {
                $table->unique(['facility_id', 'patient_number']);
            }

            if (! Schema::hasIndex('patients', ['facility_id', 'name'])) {
                $table->index(['facility_id', 'name']);
            }

            if (! Schema::hasIndex('patients', ['facility_id', 'national_id'])) {
                $table->index(['facility_id', 'national_id']);
            }
        });

        if (! Schema::hasTable('payers')) {
            Schema::create('payers', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('facility_id')->constrained()->restrictOnDelete();
                $table->string('code');
                $table->string('name');
                $table->string('type', 30)->default('cash');
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['facility_id', 'id']);
                $table->unique(['facility_id', 'code']);
            });
        }

        if (! Schema::hasTable('services')) {
            Schema::create('services', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('facility_id')->constrained()->restrictOnDelete();
                $table->string('code');
                $table->string('name');
                $table->string('category', 30)->default('consultation');
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['facility_id', 'id']);
                $table->unique(['facility_id', 'code']);
            });
        }

        if (! Schema::hasTable('prices')) {
            Schema::create('prices', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('facility_id')->constrained()->restrictOnDelete();
                $table->foreignUuid('service_id');
                $table->foreignUuid('payer_id')->nullable();
                $table->string('currency', 10)->default('SSP');
                $table->decimal('amount', 12, 2);
                $table->date('effective_from')->nullable();
                $table->date('effective_to')->nullable();
                $table->timestamps();

                $table->foreign(['facility_id', 'service_id'])
                    ->references(['facility_id', 'id'])
                    ->on('services')
                    ->restrictOnDelete();
                $table->foreign(['facility_id', 'payer_id'])
                    ->references(['facility_id', 'id'])
                    ->on('payers')
                    ->restrictOnDelete();
                $table->index(['facility_id', 'service_id', 'payer_id', 'effective_from']);
            });
        }

        if (! Schema::hasTable('visits')) {
            Schema::create('visits', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('facility_id')->constrained()->restrictOnDelete();
                $table->foreignUuid('branch_id');
                $table->foreignUuid('patient_id');
                $table->foreignUuid('payer_id')->nullable();
                $table->string('status', 30)->default('open');
                $table->boolean('emergency')->default(false);
                $table->timestamp('started_at');
                $table->timestamp('closed_at')->nullable();
                $table->text('closed_reason')->nullable();
                $table->timestamps();

                $table->foreign(['facility_id', 'branch_id'])
                    ->references(['facility_id', 'id'])
                    ->on('branches')
                    ->restrictOnDelete();
                $table->foreign(['facility_id', 'patient_id'])
                    ->references(['facility_id', 'id'])
                    ->on('patients')
                    ->restrictOnDelete();
                $table->foreign(['facility_id', 'payer_id'])
                    ->references(['facility_id', 'id'])
                    ->on('payers')
                    ->restrictOnDelete();
                $table->unique(['facility_id', 'id']);
                $table->index(['facility_id', 'status', 'started_at']);
                $table->index(['facility_id', 'patient_id', 'started_at']);
            });
        }

        if (! Schema::hasTable('queue_entries')) {
            Schema::create('queue_entries', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('facility_id')->constrained()->restrictOnDelete();
                $table->foreignUuid('branch_id');
                $table->foreignUuid('visit_id');
                $table->foreignUuid('patient_id');
                $table->string('status', 30)->default('waiting');
                $table->boolean('emergency')->default(false);
                $table->timestamp('queued_at');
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
            });
        }

        if (! Schema::hasIndex('queue_entries', ['facility_id', 'visit_id'], 'unique')) {
            Schema::table('queue_entries', function (Blueprint $table) {
                $table->unique(['facility_id', 'visit_id']);
            });
        }

        if (! Schema::hasIndex('queue_entries', ['facility_id', 'branch_id', 'status', 'emergency', 'queued_at'])) {
            Schema::table('queue_entries', function (Blueprint $table) {
                $table->index(
                    ['facility_id', 'branch_id', 'status', 'emergency', 'queued_at'],
                    'queue_entries_queue_order_idx',
                );
            });
        }

        Schema::create('charges', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('facility_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('visit_id');
            $table->foreignUuid('service_id');
            $table->foreignUuid('payer_id')->nullable();
            $table->string('charge_source_type');
            $table->uuid('charge_source_id');
            $table->string('currency', 10)->default('SSP');
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('total_amount', 12, 2);
            $table->string('status', 30)->default('pending');
            $table->timestamp('charged_at');
            $table->timestamps();

            $table->foreign(['facility_id', 'visit_id'])
                ->references(['facility_id', 'id'])
                ->on('visits')
                ->restrictOnDelete();
            $table->foreign(['facility_id', 'service_id'])
                ->references(['facility_id', 'id'])
                ->on('services')
                ->restrictOnDelete();
            $table->foreign(['facility_id', 'payer_id'])
                ->references(['facility_id', 'id'])
                ->on('payers')
                ->restrictOnDelete();
            $table->unique(['facility_id', 'charge_source_type', 'charge_source_id']);
            $table->index(['facility_id', 'visit_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('charges');
        Schema::dropIfExists('queue_entries');
        Schema::dropIfExists('visits');
        Schema::dropIfExists('prices');
        Schema::dropIfExists('services');
        Schema::dropIfExists('payers');
        Schema::dropIfExists('patients');

        if (Schema::hasIndex('branches', ['facility_id', 'id'], 'unique')) {
            Schema::table('branches', function (Blueprint $table) {
                $table->dropUnique(['facility_id', 'id']);
            });
        }
    }
};
