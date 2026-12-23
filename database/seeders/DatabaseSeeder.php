<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed made-up demo data. InteractiveDemoSeeder refuses to run outside a local or demo database.
     */
    public function run(): void
    {
        $this->call(InteractiveDemoSeeder::class);
    }
}
