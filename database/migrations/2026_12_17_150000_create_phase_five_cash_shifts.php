<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_shifts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('facility_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('branch_id');
            $table->foreignUuid('opened_by');
            $table->foreignUuid('closed_by')->nullable();
            $table->string('status', 20)->default('open');
            $table->decimal('opening_ssp', 12, 2)->default(0);
            $table->decimal('opening_usd', 12, 2)->default(0);
            $table->decimal('expected_ssp', 12, 2)->nullable();
            $table->decimal('expected_usd', 12, 2)->nullable();
            $table->decimal('counted_ssp', 12, 2)->nullable();
            $table->decimal('counted_usd', 12, 2)->nullable();
            $table->decimal('variance_ssp', 12, 2)->nullable();
            $table->decimal('variance_usd', 12, 2)->nullable();
            $table->timestamp('opened_at');
            $table->timestamp('closed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign(['facility_id', 'branch_id'])
                ->references(['facility_id', 'id'])
                ->on('branches')
                ->restrictOnDelete();
            $table->foreign('opened_by')
                ->references('id')
                ->on('users')
                ->restrictOnDelete();
            $table->foreign('closed_by')
                ->references('id')
                ->on('users')
                ->restrictOnDelete();
            $table->unique(['facility_id', 'id']);
            $table->index(['facility_id', 'branch_id', 'status', 'opened_at']);
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->foreignUuid('cash_shift_id')->nullable()->after('exchange_rate_id');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->foreign(['facility_id', 'cash_shift_id'])
                ->references(['facility_id', 'id'])
                ->on('cash_shifts')
                ->restrictOnDelete();
            $table->index(['facility_id', 'cash_shift_id', 'method', 'currency']);
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign(['facility_id', 'cash_shift_id']);
            $table->dropIndex(['facility_id', 'cash_shift_id', 'method', 'currency']);
            $table->dropColumn('cash_shift_id');
        });

        Schema::dropIfExists('cash_shifts');
    }
};
