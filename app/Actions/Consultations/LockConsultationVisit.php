<?php

namespace App\Actions\Consultations;

use App\Models\QueueEntry;
use App\Models\Room;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Locks an open visit that is in the signed-in consultation room.
 * Call inside a database transaction.
 */
class LockConsultationVisit
{
    public function handle(User $actor, Visit $visit, Request $request): Visit
    {
        $branchId = $request->session()->get('branch_id');
        $roomId = $request->session()->get('room_id');

        abort_unless(is_string($branchId), 403);

        $locked = Visit::withoutGlobalScopes()
            ->where('facility_id', $actor->facility_id)
            ->where('branch_id', $branchId)
            ->whereKey($visit->getKey())
            ->lockForUpdate()
            ->firstOrFail();

        $inMyRoom = is_string($roomId)
            && Room::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('branch_id', $branchId)
                ->where('type', 'consultation')
                ->where('is_active', true)
                ->whereKey($roomId)
                ->exists()
            && QueueEntry::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('visit_id', $locked->id)
                ->where('room_id', $roomId)
                ->whereIn('status', ['triaged', 'consulted'])
                ->exists();

        if ($locked->status !== 'open' || ! $inMyRoom) {
            throw ValidationException::withMessages([
                'body' => 'This patient is not open in your consultation room.',
            ]);
        }

        return $locked;
    }
}
