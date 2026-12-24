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

class AssignTriageRoom
{
    public function __construct(private RecordAuditEvent $recordAuditEvent, private ConsultationFeeGate $gate) {}

    public function handle(User $actor, Visit $visit, string $branchId, string $roomId, Request $request): void
    {
        DB::transaction(function () use ($actor, $visit, $branchId, $roomId, $request): void {
            $locked = Visit::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('branch_id', $branchId)
                ->whereKey($visit->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $entry = QueueEntry::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('visit_id', $locked->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'open' || ! in_array($entry->status, ['waiting', 'awaiting_payment'], true)) {
                throw ValidationException::withMessages(['room_id' => 'This patient is already past check-in.']);
            }

            if ($entry->status === 'awaiting_payment' || $this->gate->blocks($locked)) {
                throw ValidationException::withMessages(['room_id' => 'The consultation fee must be paid in full first.']);
            }

            $room = Room::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('branch_id', $branchId)
                ->where('type', 'triage')
                ->where('is_active', true)
                ->whereKey($roomId)
                ->first();

            if ($room === null) {
                throw ValidationException::withMessages(['room_id' => 'Choose an active triage room in this branch.']);
            }

            $previousRoomId = $entry->room_id;
            $entry->update([
                'from_room_id' => $previousRoomId,
                'room_id' => $room->id,
                'destination_room_id' => null,
                'arrived_at' => now(),
            ]);

            $this->recordAuditEvent->handle($actor, 'queue.assigned_to_triage', $request, $entry, [
                'visit_id' => $locked->id,
                'from_room_id' => $previousRoomId,
                'to_room_id' => $room->id,
            ]);
        });
    }
}
