<?php

namespace App\Actions\Queue;

use App\Models\QueueEntry;
use App\Models\Room;

/** Shares patients between rooms of one type: fewest patients first, then by name. */
class LeastBusyRoom
{
    public function handle(string $facilityId, string $branchId, string $type): ?Room
    {
        $rooms = Room::withoutGlobalScopes()
            ->where('facility_id', $facilityId)
            ->where('branch_id', $branchId)
            ->where('type', $type)
            ->where('is_active', true)
            ->orderBy('name')
            ->orderBy('id')
            ->get();
        $counts = QueueEntry::withoutGlobalScopes()
            ->whereIn('room_id', $rooms->modelKeys())
            ->where('status', '!=', 'completed')
            ->selectRaw('room_id, count(*) as total')
            ->groupBy('room_id')
            ->pluck('total', 'room_id');

        return $rooms->sortBy(fn (Room $room): int => (int) ($counts[$room->id] ?? 0))->first();
    }
}
