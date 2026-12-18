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
        Schema::create('invoices', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('facility_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('branch_id');
            $table->foreignUuid('visit_id');
            $table->foreignUuid('payer_id')->nullable();
            $table->string('invoice_number');
            $table->string('currency', 10)->default('SSP');
            $table->decimal('total_amount', 12, 2);
            $table->string('status', 30)->default('open');
            $table->timestamp('issued_at')->nullable();
            $table->timestamps();

            $table->foreign(['facility_id', 'branch_id'])
                ->references(['facility_id', 'id'])
                ->on('branches')
                ->restrictOnDelete();
            $table->foreign(['facility_id', 'visit_id'])
                ->references(['facility_id', 'id'])
                ->on('visits')
                ->restrictOnDelete();
            $table->foreign(['facility_id', 'payer_id'])
                ->references(['facility_id', 'id'])
                ->on('payers')
                ->restrictOnDelete();
            $table->unique(['facility_id', 'id']);
            $table->unique(['facility_id', 'invoice_number']);
            $table->index(['facility_id', 'visit_id', 'status']);
            $table->index(['facility_id', 'branch_id', 'status', 'issued_at']);
        });

        Schema::create('invoice_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('facility_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('invoice_id');
            $table->foreignUuid('charge_id');
            $table->string('description');
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 12, 2);
            $table->decimal('total_amount', 12, 2);
            $table->string('status', 30)->default('active');
            $table->uuid('voided_by')->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->text('void_reason')->nullable();
            $table->timestamps();

            $table->foreign(['facility_id', 'invoice_id'])
                ->references(['facility_id', 'id'])
                ->on('invoices')
                ->restrictOnDelete();
            $table->foreign(['facility_id', 'charge_id'])
                ->references(['facility_id', 'id'])
                ->on('charges')
                ->restrictOnDelete();
            $table->foreign('voided_by')
                ->references('id')
                ->on('users')
                ->restrictOnDelete();
            $table->unique(['facility_id', 'id']);
            $table->unique(['facility_id', 'charge_id']);
            $table->index(['facility_id', 'invoice_id', 'status']);
        });

        Schema::create('exchange_rates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('facility_id')->constrained()->restrictOnDelete();
            $table->string('from_currency', 10);
            $table->string('to_currency', 10);
            $table->decimal('rate', 18, 8);
            $table->timestamp('effective_at');
            $table->uuid('created_by')->nullable();
            $table->timestamps();

            $table->foreign('created_by')
                ->references('id')
                ->on('users')
                ->restrictOnDelete();
            $table->unique(['facility_id', 'id']);
            $table->unique(
                ['facility_id', 'from_currency', 'to_currency', 'effective_at'],
                'exchange_rates_currency_pair_effective_unique'
            );
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('facility_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('invoice_id');
            $table->foreignUuid('exchange_rate_id')->nullable();
            $table->string('method', 30);
            $table->string('currency', 10);
            $table->decimal('amount', 12, 2);
            $table->decimal('exchange_rate', 18, 8);
            $table->decimal('invoice_amount', 12, 2);
            $table->string('reference')->nullable();
            $table->string('idempotency_key', 64)->nullable();
            $table->uuid('received_by')->nullable();
            $table->timestamp('paid_at');
            $table->timestamps();

            $table->foreign(['facility_id', 'invoice_id'])
                ->references(['facility_id', 'id'])
                ->on('invoices')
                ->restrictOnDelete();
            $table->foreign(['facility_id', 'exchange_rate_id'])
                ->references(['facility_id', 'id'])
                ->on('exchange_rates')
                ->restrictOnDelete();
            $table->foreign('received_by')
                ->references('id')
                ->on('users')
                ->restrictOnDelete();
            $table->unique(['facility_id', 'id']);
            $table->unique(['facility_id', 'idempotency_key']);
            $table->index(['facility_id', 'invoice_id', 'paid_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('exchange_rates');
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
    }
};
