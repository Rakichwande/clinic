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
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('facility_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('batch_id');
            $table->foreignUuid('prescription_id')->nullable();
            $table->uuid('performed_by');
            $table->string('movement_type', 30);
            $table->decimal('quantity_change', 12, 3);
            $table->decimal('quantity_before', 12, 3);
            $table->decimal('quantity_after', 12, 3);
            $table->decimal('unit_cost', 12, 2)->nullable();
            $table->text('reason')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->foreign(['facility_id', 'batch_id'])
                ->references(['facility_id', 'id'])
                ->on('batches')
                ->restrictOnDelete();
            $table->foreign(['facility_id', 'prescription_id'])
                ->references(['facility_id', 'id'])
                ->on('prescriptions')
                ->restrictOnDelete();
            $table->foreign('performed_by')
                ->references('id')
                ->on('users')
                ->restrictOnDelete();
            $table->unique(['facility_id', 'id']);
            $table->index(['facility_id', 'batch_id', 'occurred_at']);
            $table->index(['facility_id', 'prescription_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
