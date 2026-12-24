<?php

namespace App\Actions\Triage;

use App\Actions\Audit\RecordAuditEvent;
use App\Actions\Visits\CreateChargeForVisit;
use App\Models\QueueEntry;
use App\Models\Room;
use App\Models\Service;
use App\Models\TriageProcedure;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Records a procedure done at triage and bills it in the same transaction. */
class RecordProcedure
{
    public function __construct(
        private CreateChargeForVisit $createChargeForVisit,
        private RecordAuditEvent $recordAuditEvent,
    ) {}

    /** @param  array{service_id: string, quantity: int|string, notes?: string|null}  $data */
    public function handle(User $actor, Visit $visit, string $branchId, array $data, Request $request): TriageProcedure
    {
        return DB::transaction(function () use ($actor, $visit, $branchId, $data, $request): TriageProcedure {
            $lockedVisit = Visit::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('branch_id', $branchId)
                ->where('status', 'open')
                ->whereKey($visit->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $roomId = $request->session()->get('room_id');
            $inMyTriageRoom = is_string($roomId)
                && Room::withoutGlobalScopes()
                    ->where('facility_id', $actor->facility_id)
                    ->where('branch_id', $branchId)
                    ->where('type', 'triage')
                    ->whereKey($roomId)
                    ->exists()
                && QueueEntry::withoutGlobalScopes()
                    ->where('facility_id', $actor->facility_id)
                    ->where('visit_id', $lockedVisit->id)
                    ->where('room_id', $roomId)
                    ->whereIn('status', ['waiting', 'triaged'])
                    ->lockForUpdate()
                    ->exists();

            if (! $inMyTriageRoom) {
                throw ValidationException::withMessages([
                    'service_id' => 'This patient is not waiting in your signed-in triage room.',
                ]);
            }

            $service = Service::query()
                ->where('facility_id', $actor->facility_id)
                ->where('category', 'procedure')
                ->where('is_active', true)
                ->whereKey($data['service_id'])
                ->firstOrFail();

            $procedure = TriageProcedure::create([
                'facility_id' => $actor->facility_id,
                'branch_id' => $branchId,
                'visit_id' => $lockedVisit->id,
                'service_id' => $service->id,
                'performed_by' => $actor->id,
                'quantity' => (int) $data['quantity'],
                'notes' => $data['notes'] ?? null,
                'performed_at' => now(),
            ]);

            $this->createChargeForVisit->handle(
                $actor,
                $lockedVisit,
                $service,
                'triage_procedure',
                $procedure->id,
                $request,
                (int) $data['quantity'],
            );

            $this->recordAuditEvent->handle($actor, 'triage.procedure_recorded', $request, $procedure, [
                'visit_id' => $lockedVisit->id,
                'service_id' => $service->id,
            ]);

            return $procedure;
        });
    }
}
