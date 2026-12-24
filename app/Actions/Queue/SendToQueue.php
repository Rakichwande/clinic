<?php

namespace App\Actions\Queue;

use App\Actions\Audit\RecordAuditEvent;
use App\Models\Patient;
use App\Models\QueueEntry;
use App\Models\Room;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SendToQueue
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    public function handle(User $actor, Visit $visit, string $branchId, Request $request): QueueEntry
    {
        return DB::transaction(function () use ($actor, $visit, $branchId, $request): QueueEntry {
            $lockedVisit = Visit::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('branch_id', $branchId)
                ->whereKey($visit->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedVisit->status !== 'open') {
                throw ValidationException::withMessages([
                    'visit' => 'Only open visits can be sent to the queue.',
                ]);
            }

            if (QueueEntry::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('visit_id', $lockedVisit->id)
                ->exists()) {
                throw ValidationException::withMessages([
                    'visit' => 'This visit is already in the queue.',
                ]);
            }

            // Lock the patient so two desks cannot queue them at once.
            Patient::query()
                ->where('facility_id', $actor->facility_id)
                ->whereKey($lockedVisit->patient_id)
                ->lockForUpdate()
                ->firstOrFail();

            if (QueueEntry::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('patient_id', $lockedVisit->patient_id)
                ->where(fn ($query) => $query
                    ->whereIn('status', ['waiting', 'triaged'])
                    ->orWhereNotNull('return_room_id'))
                ->exists()) {
                throw ValidationException::withMessages([
                    'visit' => 'This patient is already in the queue.',
                ]);
            }

            $triageRoom = Room::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('branch_id', $branchId)
                ->where('type', 'triage')
                ->where('is_active', true)
                ->orderBy('name')
                ->orderBy('id')
                ->first();

            if ($triageRoom === null) {
                throw ValidationException::withMessages([
                    'visit' => 'No active Triage room is configured for this branch. Create and activate one before sending patients to the queue.',
                ]);
            }

            $receptionRoomId = Room::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('branch_id', $branchId)
                ->where('type', 'reception')
                ->where('is_active', true)
                ->orderBy('name')
                ->orderBy('id')
                ->value('id');

            $queuedAt = now();

            $entry = QueueEntry::create([
                'facility_id' => $actor->facility_id,
                'branch_id' => $branchId,
                'visit_id' => $lockedVisit->id,
                'patient_id' => $lockedVisit->patient_id,
                'room_id' => $triageRoom->id,
                'from_room_id' => $receptionRoomId,
                'status' => 'waiting',
                'emergency' => $lockedVisit->emergency,
                'queued_at' => $queuedAt,
                'arrived_at' => $queuedAt,
            ]);

            $this->recordAuditEvent->handle(
                $actor,
                'queue.sent',
                $request,
                $entry,
                ['emergency' => $entry->emergency],
            );

            return $entry;
        });
    }
}
