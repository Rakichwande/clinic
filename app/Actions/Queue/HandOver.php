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

/** Moves a patient the doctor has finished with between Doctor, Billing and Pharmacy. */
class HandOver
{
    public function __construct(private RecordAuditEvent $recordAuditEvent, private LeastBusyRoom $leastBusyRoom) {}

    public function handle(User $actor, Visit $visit, string $fromRoomId, string $toType, ?string $note, Request $request): void
    {
        DB::transaction(function () use ($actor, $visit, $fromRoomId, $toType, $note, $request): void {
            $entry = QueueEntry::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('branch_id', $visit->branch_id)
                ->where('visit_id', $visit->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($entry->status !== 'consulted' || $entry->return_room_id !== null || $entry->room_id !== $fromRoomId) {
                throw ValidationException::withMessages(['visit' => 'This patient is no longer waiting in your room.']);
            }

            // A patient going back to the doctor returns to the same room.
            $room = ($toType === 'consultation' && $entry->doctor_room_id !== null
                ? Room::withoutGlobalScopes()
                    ->where('branch_id', $visit->branch_id)
                    ->where('type', $toType)
                    ->where('is_active', true)
                    ->find($entry->doctor_room_id)
                : null) ?? $this->leastBusyRoom->handle($actor->facility_id, $visit->branch_id, $toType);

            if ($room === null) {
                throw ValidationException::withMessages(['visit' => "No active {$toType} room is set up."]);
            }

            $fromType = Room::withoutGlobalScopes()->whereKey($fromRoomId)->value('type');
            $entry->update([
                'from_room_id' => $fromRoomId,
                'room_id' => $room->id,
                'doctor_room_id' => $fromType === 'consultation' ? $fromRoomId : $entry->doctor_room_id,
                'handover_note' => $note,
                'arrived_at' => now(),
            ]);
            $this->recordAuditEvent->handle($actor, 'queue.handed_over', $request, $entry, [
                'visit_id' => $visit->id, 'from' => $fromType, 'to' => $toType, 'note' => $note,
            ]);
        });
    }
}
