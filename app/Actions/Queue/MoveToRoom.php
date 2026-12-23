<?php

namespace App\Actions\Queue;

use App\Actions\Audit\RecordAuditEvent;
use App\Models\QueueEntry;
use App\Models\Room;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MoveToRoom
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    public function handle(
        User $actor,
        Visit $visit,
        string $branchId,
        string $destinationRoomId,
        Request $request,
    ): QueueEntry {
        return DB::transaction(function () use (
            $actor,
            $visit,
            $branchId,
            $destinationRoomId,
            $request,
        ): QueueEntry {
            $lockedVisit = Visit::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('branch_id', $branchId)
                ->whereKey($visit->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedVisit->status !== 'open') {
                throw ValidationException::withMessages([
                    'visit' => 'Only open visits can be moved to a consultation room.',
                ]);
            }

            $queueEntry = QueueEntry::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('branch_id', $branchId)
                ->where('visit_id', $lockedVisit->id)
                ->lockForUpdate()
                ->first();

            if ($queueEntry === null || $queueEntry->status !== 'triaged') {
                throw ValidationException::withMessages([
                    'visit' => 'Only patients who have completed triage can be moved to a consultation room.',
                ]);
            }

            $roomId = $request->session()->get('room_id');
            $triageRoom = is_string($roomId)
                ? Room::withoutGlobalScopes()
                    ->where('facility_id', $actor->facility_id)
                    ->where('branch_id', $branchId)
                    ->where('type', 'triage')
                    ->where('is_active', true)
                    ->whereKey($roomId)
                    ->lockForUpdate()
                    ->first()
                : null;

            if ($triageRoom === null) {
                throw ValidationException::withMessages([
                    'visit' => 'Sign in to an active triage room before moving patients.',
                ]);
            }

            if ($queueEntry->room_id !== $triageRoom->id) {
                throw ValidationException::withMessages([
                    'visit' => 'Only patients in your signed-in triage room can be moved.',
                ]);
            }

            $destinationRoom = Room::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('branch_id', $branchId)
                ->where('type', 'consultation')
                ->where('is_active', true)
                ->whereKey($destinationRoomId)
                ->lockForUpdate()
                ->first();

            if ($destinationRoom === null) {
                throw ValidationException::withMessages([
                    'room_id' => 'Choose an active consultation room in this branch.',
                ]);
            }

            $queueEntry->update([
                'room_id' => $destinationRoom->id,
                'from_room_id' => $triageRoom->id,
                'arrived_at' => now(),
            ]);

            $this->recordAuditEvent->handle(
                $actor,
                'queue.moved',
                $request,
                $queueEntry,
                [
                    'visit_id' => $lockedVisit->id,
                    'from_room_id' => $triageRoom->id,
                    'to_room_id' => $destinationRoom->id,
                ],
            );

            return $queueEntry;
        });
    }
}
