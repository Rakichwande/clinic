<?php

namespace App\Actions\Consultations;

use App\Actions\Audit\RecordAuditEvent;
use App\Models\ClinicalEntry;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AddClinicalEntry
{
    public function __construct(
        private LockConsultationVisit $lockVisit,
        private RecordAuditEvent $recordAuditEvent,
    ) {}

    public function handle(User $actor, Visit $visit, string $category, string $body, Request $request): ClinicalEntry
    {
        return DB::transaction(function () use ($actor, $visit, $category, $body, $request): ClinicalEntry {
            $locked = $this->lockVisit->handle($actor, $visit, $request);

            $entry = ClinicalEntry::create([
                'facility_id' => $actor->facility_id,
                'branch_id' => $locked->branch_id,
                'visit_id' => $locked->id,
                'patient_id' => $locked->patient_id,
                'category' => $category,
                'body' => $body,
                'recorded_by' => $actor->id,
            ]);

            // The text stays out of the audit log on purpose.
            $this->recordAuditEvent->handle($actor, 'clinical_entries.added', $request, $entry, [
                'category' => $category,
            ]);

            return $entry;
        });
    }
}
