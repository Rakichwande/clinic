<?php

namespace App\Actions\Consultations;

use App\Actions\Audit\RecordAuditEvent;
use App\Models\ClinicalEntry;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RemoveClinicalEntry
{
    public function __construct(
        private LockConsultationVisit $lockVisit,
        private RecordAuditEvent $recordAuditEvent,
    ) {}

    /** Entries are hidden, never erased. */
    public function handle(User $actor, Visit $visit, string $entryId, Request $request): void
    {
        DB::transaction(function () use ($actor, $visit, $entryId, $request): void {
            $locked = $this->lockVisit->handle($actor, $visit, $request);

            $entry = ClinicalEntry::query()
                ->forVisit($locked)
                ->whereKey($entryId)
                ->lockForUpdate()
                ->firstOrFail();

            $entry->update(['removed_by' => $actor->id]);
            $entry->delete();

            $this->recordAuditEvent->handle($actor, 'clinical_entries.removed', $request, $entry, [
                'category' => $entry->category,
            ]);
        });
    }
}
