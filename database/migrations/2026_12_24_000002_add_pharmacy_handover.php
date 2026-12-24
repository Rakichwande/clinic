<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('queue_entries', function (Blueprint $table) {
            // Why the patient was sent back, and which doctor's room to send them back to.
            $table->text('handover_note')->nullable();
            $table->uuid('doctor_room_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('queue_entries', function (Blueprint $table) {
            $table->dropColumn(['handover_note', 'doctor_room_id']);
        });
    }
};
