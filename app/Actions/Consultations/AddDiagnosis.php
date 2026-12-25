<?php

namespace App\Actions\Consultations;

use App\Actions\Audit\RecordAuditEvent;
use App\Models\Consultation;
use App\Models\Diagnosis;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Adds to the record after the consultation; earlier diagnoses are never changed. */
class AddDiagnosis
{
    public function __construct(private LockConsultationVisit $lockVisit, private RecordAuditEvent $recordAuditEvent) {}

    /** @param  array{diagnosis: string, icd_code?: string|null, type: string}  $data */
    public function handle(User $actor, Visit $visit, array $data, Request $request): void
    {
        DB::transaction(function () use ($actor, $visit, $data, $request): void {
            $locked = $this->lockVisit->handle($actor, $visit, $request);
            $consultation = Consultation::withoutGlobalScopes()
                ->where('visit_id', $locked->id)
                ->latest('recorded_at')
                ->first();

            if ($consultation === null) {
                throw ValidationException::withMessages([
                    'diagnosis' => 'Finish the consultation first; its form takes the first diagnosis.',
                ]);
            }

            $diagnosis = Diagnosis::create([
                'facility_id' => $actor->facility_id,
                'visit_id' => $locked->id,
                'consultation_id' => $consultation->id,
                'icd_code' => $data['icd_code'] ?? null,
                'diagnosis' => $data['diagnosis'],
                'type' => $data['type'],
                'recorded_by' => $actor->id,
                'recorded_at' => now(),
            ]);
            $this->recordAuditEvent->handle($actor, 'diagnoses.added', $request, $diagnosis, ['visit_id' => $locked->id]);
        });
    }
}
