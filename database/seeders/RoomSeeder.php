<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\QueueEntry;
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
                    ['name' => 'Triage', 'type' => 'triage'],
                    ['name' => 'Triage Room 2', 'type' => 'triage'],
                    ['name' => 'Consultation Room 1', 'type' => 'consultation'],
                    ['name' => 'Consultation Room 2', 'type' => 'consultation'],
                    ['name' => 'Laboratory', 'type' => 'laboratory'],
                    ['name' => 'Cashier', 'type' => 'billing'],
                    ['name' => 'Pharmacy', 'type' => 'pharmacy'],
                ] as $roomData) {
                    Room::withoutGlobalScopes()->updateOrCreate(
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

                $triageRoomId = Room::withoutGlobalScopes()
                    ->where('facility_id', $branch->facility_id)
                    ->where('branch_id', $branch->id)
                    ->where('name', 'Triage')
                    ->value('id');

                $consultationRoomId = Room::withoutGlobalScopes()
                    ->where('facility_id', $branch->facility_id)
                    ->where('branch_id', $branch->id)
                    ->where('name', 'Consultation Room 1')
                    ->value('id');

                QueueEntry::withoutGlobalScopes()
                    ->where('facility_id', $branch->facility_id)
                    ->where('branch_id', $branch->id)
                    ->where('status', 'waiting')
                    ->whereNull('room_id')
                    ->update([
                        'room_id' => $triageRoomId,
                        'arrived_at' => DB::raw('queued_at'),
                    ]);

                QueueEntry::withoutGlobalScopes()
                    ->where('facility_id', $branch->facility_id)
                    ->where('branch_id', $branch->id)
                    ->whereIn('status', ['triaged', 'consulted'])
                    ->whereNull('room_id')
                    ->update([
                        'room_id' => $consultationRoomId,
                        'arrived_at' => DB::raw('queued_at'),
                    ]);
            }
        });
    }
}
