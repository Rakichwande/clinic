<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('queue_entries', function (Blueprint $table) {
            // Set while the patient is away at the lab: the consultation room to return to.
            $table->uuid('return_room_id')->nullable();
        });

        Schema::table('services', function (Blueprint $table) {
            $table->string('specimen', 60)->nullable();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('specimen', 60)->nullable();
            $table->timestamp('sample_received_at')->nullable();
            $table->unsignedInteger('turnaround_time')->nullable();
            $table->string('turnaround_unit', 10)->nullable();
            $table->string('specimen_condition', 120)->nullable();
            $table->string('sample_tag', 60)->nullable();
        });

        Schema::table('test_components', function (Blueprint $table) {
            $table->decimal('lower_limit', 12, 3)->nullable();
            $table->decimal('upper_limit', 12, 3)->nullable();
        });

        Schema::table('lab_results', function (Blueprint $table) {
            $table->string('interpretation', 20)->nullable();
            $table->boolean('is_anomalous')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('queue_entries', fn (Blueprint $table) => $table->dropColumn('return_room_id'));
        Schema::table('services', fn (Blueprint $table) => $table->dropColumn('specimen'));
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn([
            'specimen', 'sample_received_at', 'turnaround_time', 'turnaround_unit', 'specimen_condition', 'sample_tag',
        ]));
        Schema::table('test_components', fn (Blueprint $table) => $table->dropColumn(['lower_limit', 'upper_limit']));
        Schema::table('lab_results', fn (Blueprint $table) => $table->dropColumn(['interpretation', 'is_anomalous']));
    }
};
