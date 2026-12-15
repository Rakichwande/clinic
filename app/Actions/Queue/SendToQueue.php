<?php

namespace App\Actions\Queue;

use App\Actions\Audit\RecordAuditEvent;
use App\Models\QueueEntry;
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

            $entry = QueueEntry::create([
                'facility_id' => $actor->facility_id,
                'branch_id' => $branchId,
                'visit_id' => $lockedVisit->id,
                'patient_id' => $lockedVisit->patient_id,
                'status' => 'waiting',
                'emergency' => $lockedVisit->emergency,
                'queued_at' => now(),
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
