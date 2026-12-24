<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('queue_entries', function (Blueprint $table) {
            // Where a cash patient goes once the cashier records payment.
            $table->foreignUuid('destination_room_id')->nullable();
            $table->foreign(['facility_id', 'destination_room_id'])
                ->references(['facility_id', 'id'])
                ->on('rooms')
                ->restrictOnDelete();
        });

        Schema::create('triage_procedures', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('facility_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('branch_id');
            $table->foreignUuid('visit_id');
            $table->foreignUuid('service_id');
            $table->foreignUuid('performed_by');
            $table->unsignedInteger('quantity')->default(1);
            $table->text('notes')->nullable();
            $table->timestamp('performed_at');
            $table->timestamps();

            $table->foreign(['facility_id', 'branch_id'])->references(['facility_id', 'id'])->on('branches')->restrictOnDelete();
            $table->foreign(['facility_id', 'visit_id'])->references(['facility_id', 'id'])->on('visits')->restrictOnDelete();
            $table->foreign(['facility_id', 'service_id'])->references(['facility_id', 'id'])->on('services')->restrictOnDelete();
            $table->index(['facility_id', 'visit_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('triage_procedures');

        Schema::table('queue_entries', function (Blueprint $table) {
            $table->dropForeign(['facility_id', 'destination_room_id']);
            $table->dropColumn('destination_room_id');
        });
    }
};
