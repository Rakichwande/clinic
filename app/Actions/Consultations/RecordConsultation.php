<?php

namespace App\Actions\Consultations;

use App\Actions\Audit\RecordAuditEvent;
use App\Models\Consultation;
use App\Models\Diagnosis;
use App\Models\QueueEntry;
use App\Models\Room;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordConsultation
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    /**
     * @param  array{
     *     chief_complaint: string,
     *     history?: string|null,
     *     examination?: string|null,
     *     assessment?: string|null,
     *     plan?: string|null,
     *     diagnoses?: array<int, array{diagnosis: string, icd_code?: string|null, type: string}>
     * }  $data
     */
    public function handle(
        User $actor,
        Visit $visit,
        string $branchId,
        array $data,
        Request $request,
    ): Consultation {
        return DB::transaction(function () use ($actor, $visit, $branchId, $data, $request): Consultation {
            $lockedVisit = Visit::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('branch_id', $branchId)
                ->whereKey($visit->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedVisit->status !== 'open') {
                throw ValidationException::withMessages([
                    'visit' => 'Only open visits can have a consultation recorded.',
                ]);
            }

            $roomId = $request->session()->get('room_id');
            $consultationRoom = is_string($roomId)
                ? Room::withoutGlobalScopes()
                    ->where('facility_id', $actor->facility_id)
                    ->where('branch_id', $branchId)
                    ->where('type', 'consultation')
                    ->where('is_active', true)
                    ->whereKey($roomId)
                    ->first()
                : null;

            if ($consultationRoom === null) {
                throw ValidationException::withMessages([
                    'visit' => 'Sign in to an active consultation room before recording a consultation.',
                ]);
            }

            $queueEntry = QueueEntry::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('branch_id', $branchId)
                ->where('visit_id', $lockedVisit->id)
                ->where('room_id', $consultationRoom->id)
                ->where('status', 'triaged')
                ->lockForUpdate()
                ->first();

            if ($queueEntry === null) {
                throw ValidationException::withMessages([
                    'visit' => 'Only patients who have completed triage can be consulted.',
                ]);
            }

            $consultation = Consultation::create([
                'facility_id' => $actor->facility_id,
                'branch_id' => $branchId,
                'visit_id' => $lockedVisit->id,
                'patient_id' => $lockedVisit->patient_id,
                'clinician_id' => $actor->id,
                'chief_complaint' => $data['chief_complaint'],
                'history' => $data['history'] ?? null,
                'examination' => $data['examination'] ?? null,
                'assessment' => $data['assessment'] ?? null,
                'plan' => $data['plan'] ?? null,
                'recorded_at' => now(),
            ]);

            foreach ($data['diagnoses'] ?? [] as $diagnosisData) {
                Diagnosis::create([
                    'facility_id' => $actor->facility_id,
                    'visit_id' => $lockedVisit->id,
                    'consultation_id' => $consultation->id,
                    'icd_code' => $diagnosisData['icd_code'] ?? null,
                    'diagnosis' => $diagnosisData['diagnosis'],
                    'type' => $diagnosisData['type'],
                    'recorded_by' => $actor->id,
                    'recorded_at' => now(),
                ]);
            }

            $queueEntry->update(['status' => 'consulted']);

            $this->recordAuditEvent->handle(
                $actor,
                'consultations.recorded',
                $request,
                $consultation,
                [
                    'visit_id' => $lockedVisit->id,
                    'diagnosis_count' => count($data['diagnoses'] ?? []),
                ],
            );

            return $consultation;
        });
    }
}
