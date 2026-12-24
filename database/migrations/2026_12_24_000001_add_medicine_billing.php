<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A medicine's price lives in `prices`, through the service it is billed as.
        Schema::table('products', function (Blueprint $table) {
            $table->uuid('service_id')->nullable()->after('facility_id');
            $table->foreign(['facility_id', 'service_id'])
                ->references(['facility_id', 'id'])->on('services')->restrictOnDelete();
        });

        // One spelling for a reversed charge.
        DB::table('charges')->where('status', 'voided')->update(['status' => 'void']);
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['facility_id', 'service_id']);
            $table->dropColumn('service_id');
        });
    }
};
