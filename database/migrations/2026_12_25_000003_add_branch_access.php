<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->boolean('all_branches')->default(false));
        Schema::create('branch_user', function (Blueprint $table) {
            $table->foreignUuid('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['branch_id', 'user_id']);
        });

        // Existing users keep the access they have today, so nobody is locked out.
        DB::table('users')->update(['all_branches' => true]);
    }

    public function down(): void
    {
        Schema::dropIfExists('branch_user');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('all_branches'));
    }
};
