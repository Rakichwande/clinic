<?php

namespace App\Actions\Queue;

use App\Models\QueueEntry;
use App\Models\Room;
use App\Models\Visit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Nobody signs in to a room. Each page covers every active room of its type in
 * the user's branch, and actions use the room the patient is queued in.
 */
class StationRooms
{
    /**
     * The active rooms of this type in the user's branch, for use in whereIn().
     *
     * @return Builder<Room>
     */
    public function ids(Request $request, string $type): Builder
    {
        return $this->query($request, $type)->select('id');
    }

    /** The room of this type that the patient is queued in, if any. */
    public function holding(Request $request, Visit $visit, string $type): ?Room
    {
        return $this->query($request, $type)
            ->whereIn('id', QueueEntry::query()->where('visit_id', $visit->getKey())->select('room_id'))
            ->first();
    }

    /** @return Builder<Room> */
    private function query(Request $request, string $type): Builder
    {
        return Room::query()
            ->where('facility_id', $request->user()->facility_id)
            ->where('branch_id', $request->session()->get('branch_id'))
            ->where('type', $type)
            ->where('is_active', true);
    }
}
