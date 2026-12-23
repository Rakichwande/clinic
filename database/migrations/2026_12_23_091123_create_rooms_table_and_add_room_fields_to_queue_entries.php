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
        Schema::create('rooms', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('facility_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('branch_id');
            $table->string('name');
            $table->string('type', 30);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign(['facility_id', 'branch_id'])
                ->references(['facility_id', 'id'])
                ->on('branches')
                ->restrictOnDelete();
            $table->unique(['facility_id', 'id']);
            $table->unique(['facility_id', 'branch_id', 'name']);
            $table->index(
                ['facility_id', 'branch_id', 'type', 'is_active'],
                'rooms_branch_type_active_idx',
            );
        });

        Schema::table('queue_entries', function (Blueprint $table) {
            $table->foreignUuid('room_id')->nullable();
            $table->foreignUuid('from_room_id')->nullable();
            $table->timestamp('arrived_at')->nullable();

            $table->foreign(['facility_id', 'room_id'])
                ->references(['facility_id', 'id'])
                ->on('rooms')
                ->restrictOnDelete();
            $table->foreign(['facility_id', 'from_room_id'])
                ->references(['facility_id', 'id'])
                ->on('rooms')
                ->restrictOnDelete();
            $table->index(
                ['facility_id', 'branch_id', 'room_id', 'status', 'emergency', 'arrived_at'],
                'queue_room_order_idx',
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('queue_entries', function (Blueprint $table) {
            $table->dropForeign(['facility_id', 'room_id']);
            $table->dropForeign(['facility_id', 'from_room_id']);
            $table->dropIndex('queue_room_order_idx');
            $table->dropColumn(['room_id', 'from_room_id', 'arrived_at']);
        });

        Schema::dropIfExists('rooms');
    }
};
