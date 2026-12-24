<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Cash patients still at the cashier are now sent from the queue, not pre-assigned.
        DB::table('queue_entries')->where('status', 'awaiting_payment')->update(['destination_room_id' => null]);
    }

    public function down(): void {}
};
