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
        if (! Schema::hasTable('test_components')) {
            Schema::create('test_components', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('facility_id')->constrained()->restrictOnDelete();
                $table->foreignUuid('service_id');
                $table->string('name');
                $table->string('unit')->nullable();
                $table->string('reference_range')->nullable();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->foreign(['facility_id', 'service_id'])
                    ->references(['facility_id', 'id'])
                    ->on('services')
                    ->restrictOnDelete();
                $table->unique(['facility_id', 'id']);
                $table->unique(['facility_id', 'service_id', 'name']);
                $table->index(
                    ['facility_id', 'service_id', 'is_active', 'sort_order'],
                    'test_components_service_active_sort_idx'
                );
            });
        }

        if (! Schema::hasTable('lab_results')) {
            Schema::create('lab_results', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('facility_id')->constrained()->restrictOnDelete();
                $table->foreignUuid('order_id');
                $table->foreignUuid('test_component_id');
                $table->text('result_value');
                $table->text('notes')->nullable();
                $table->uuid('entered_by');
                $table->timestamp('entered_at');
                $table->uuid('approved_by')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();

                $table->foreign(['facility_id', 'order_id'])
                    ->references(['facility_id', 'id'])
                    ->on('orders')
                    ->restrictOnDelete();
                $table->foreign(['facility_id', 'test_component_id'])
                    ->references(['facility_id', 'id'])
                    ->on('test_components')
                    ->restrictOnDelete();
                $table->unique(['facility_id', 'id']);
                $table->unique(['facility_id', 'order_id', 'test_component_id']);
                $table->index(['facility_id', 'approved_at', 'entered_at']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lab_results');
        Schema::dropIfExists('test_components');
    }
};
