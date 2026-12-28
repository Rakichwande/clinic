<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Room;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RoomSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            foreach (Branch::withoutGlobalScopes()->orderBy('facility_id')->orderBy('id')->get() as $branch) {
                foreach ([
                    ['name' => 'Reception', 'type' => 'reception'],
                    ['name' => 'Triage Room 1', 'type' => 'triage'],
                    ['name' => 'Triage Room 2', 'type' => 'triage'],
                    ['name' => 'Triage Room 3', 'type' => 'triage'],
                    ['name' => 'Consultation Room 1', 'type' => 'consultation'],
                    ['name' => 'Consultation Room 2', 'type' => 'consultation'],
                    ['name' => 'Laboratory', 'type' => 'laboratory'],
                    ['name' => 'Cashier', 'type' => 'billing'],
                    ['name' => 'Pharmacy', 'type' => 'pharmacy'],
                ] as $roomData) {
                    // firstOrCreate, so re-seeding does not undo changes made in Setup.
                    Room::withoutGlobalScopes()->firstOrCreate(
                        [
                            'facility_id' => $branch->facility_id,
                            'branch_id' => $branch->id,
                            'name' => $roomData['name'],
                        ],
                        [
                            'type' => $roomData['type'],
                            'is_active' => true,
                        ],
                    );
                }
            }
        });
    }
}
