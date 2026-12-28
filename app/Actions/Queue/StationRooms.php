<?php

namespace App\Actions\Queue;

use App\Models\QueueEntry;
use App\Models\Room;
use App\Models\Visit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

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

    /**
     * The rooms of this type by name, each with how many of these patients are in it.
     *
     * @param  Builder<QueueEntry>  $entries
     * @return Collection<int, array{id: string, name: string, patients: int}>
     */
    public function tabs(Request $request, string $type, Builder $entries): Collection
    {
        $counts = (clone $entries)
            ->whereIn('room_id', $this->ids($request, $type))
            ->selectRaw('room_id, count(*) as total')
            ->groupBy('room_id')
            ->pluck('total', 'room_id');

        return $this->query($request, $type)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Room $room): array => [
                'id' => $room->id,
                'name' => $room->name,
                'patients' => (int) ($counts[$room->id] ?? 0),
            ]);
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
