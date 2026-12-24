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

    public function handle(User $actor, Visit $visit, string $branchId, ?string $roomId, Request $request, ?string $skipReason = null): void
    {
        DB::transaction(function () use ($actor, $visit, $branchId, $roomId, $request, $skipReason): void {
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

            // Locking the room stops two people filling it at the same moment.
            $room = Room::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('branch_id', $branchId)
                ->where('type', $roomId === null ? 'reception' : 'triage')
                ->where('is_active', true)
                ->when($roomId !== null, fn ($query) => $query->whereKey($roomId))
                ->orderBy('name')
                ->lockForUpdate()
                ->first();

            if ($roomId !== null && $room === null) {
                throw ValidationException::withMessages(['room_id' => 'Choose an active triage room in this branch.']);
            }

            if ($roomId !== null && ! $locked->emergency && QueueEntry::withoutGlobalScopes()
                ->where('room_id', $room->id)
                ->whereKeyNot($entry->id)
                ->whereIn('status', ['waiting', 'triaged'])
                ->exists()) {
                throw ValidationException::withMessages([
                    'room_id' => 'That room already has a patient. Wait until they move to the doctor.',
                ]);
            }

            $current = $entry->room_id === null ? null : Room::withoutGlobalScopes()->whereKey($entry->room_id)->value('type');
            $skipped = $roomId !== null && $current !== 'triage' && ! $locked->emergency
                && $this->next($actor->facility_id, $branchId) !== $locked->id;

            if ($skipped && trim((string) $skipReason) === '') {
                throw ValidationException::withMessages([
                    'skip_reason' => 'Someone checked in earlier. Say why you are skipping them.',
                ]);
            }

            $previousRoomId = $entry->room_id;
            $entry->update([
                'from_room_id' => $previousRoomId,
                'room_id' => $room?->id,
                'destination_room_id' => null,
                'arrived_at' => now(),
            ]);

            $this->recordAuditEvent->handle($actor, 'queue.assigned_to_triage', $request, $entry, [
                'visit_id' => $locked->id,
                'from_room_id' => $previousRoomId,
                'to_room_id' => $room?->id,
                'skip_reason' => $skipped ? trim((string) $skipReason) : null,
            ]);
        });
    }

    /** The visit that has waited longest and may be sent to triage now. */
    public function next(string $facilityId, string $branchId): ?string
    {
        return QueueEntry::withoutGlobalScopes()
            ->where('facility_id', $facilityId)
            ->where('branch_id', $branchId)
            ->where('status', 'waiting')
            ->where(fn ($query) => $query
                ->whereNull('room_id')
                ->orWhereIn('room_id', Room::withoutGlobalScopes()->where('type', '!=', 'triage')->select('id')))
            ->with('visit')
            ->orderBy('queued_at')
            ->orderBy('id')
            ->get()
            ->first(fn (QueueEntry $entry): bool => $entry->visit->status === 'open' && ! $this->gate->blocks($entry->visit))
            ?->visit_id;
    }
}
