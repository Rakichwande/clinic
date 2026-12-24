<?php

namespace App\Actions\Laboratory;

use App\Actions\Audit\RecordAuditEvent;
use App\Actions\Consultations\LockConsultationVisit;
use App\Models\QueueEntry;
use App\Models\Room;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SendToLab
{
    public function __construct(
        private LockConsultationVisit $lockConsultationVisit,
        private RouteLabPatient $routeLabPatient,
        private RecordAuditEvent $recordAuditEvent,
    ) {}

    public function handle(User $actor, Visit $visit, string $branchId, Request $request): string
    {
        return DB::transaction(function () use ($actor, $visit, $branchId, $request): string {
            // Confirms the visit is open and the patient is in the doctor's signed-in room.
            $lockedVisit = $this->lockConsultationVisit->handle($actor, $visit, $request);

            $hasLab = Room::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('branch_id', $branchId)
                ->where('type', 'laboratory')
                ->where('is_active', true)
                ->exists();

            if (! $hasLab) {
                throw ValidationException::withMessages(['visit' => 'This branch has no active laboratory room.']);
            }

            $queueEntry = QueueEntry::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('branch_id', $branchId)
                ->where('visit_id', $lockedVisit->id)
                ->lockForUpdate()
                ->firstOrFail();

            $queueEntry->update(['return_room_id' => $queueEntry->room_id]);
            $destination = $this->routeLabPatient->handle($lockedVisit);

            $this->recordAuditEvent->handle($actor, 'queue.sent_to_lab', $request, $queueEntry, [
                'visit_id' => $lockedVisit->id,
                'destination' => $destination,
            ]);

            return (string) $destination;
        });
    }
}
