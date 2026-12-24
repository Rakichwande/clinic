<?php

namespace App\Actions\Visits;

use App\Actions\Audit\RecordAuditEvent;
use App\Models\Charge;
use App\Models\Order;
use App\Models\Payer;
use App\Models\Prescription;
use App\Models\QueueEntry;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** The only place a visit is closed. */
class CloseVisit
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    /** The reason the visit must stay open, or null if it may close. */
    public function blocker(Visit $visit): ?string
    {
        $entry = QueueEntry::withoutGlobalScopes()->where('visit_id', $visit->id)->first();

        if ($entry?->status !== 'consulted' || $entry->return_room_id !== null) {
            return 'The doctor has not finished with this patient.';
        }

        if (Order::withoutGlobalScopes()->where('visit_id', $visit->id)
            ->whereIn('status', ['ordered', 'sample_collected'])->exists()) {
            return 'A laboratory test is still open.';
        }

        if (Prescription::withoutGlobalScopes()->where('visit_id', $visit->id)
            ->whereNotNull('product_id')->where('status', 'prescribed')->exists()) {
            return 'A medicine is waiting. Bill and dispense it, or cancel it.';
        }

        $insured = $visit->payer_id !== null && Payer::withoutGlobalScopes()
            ->whereKey($visit->payer_id)->value('type') === 'sponsor';

        return Charge::withoutGlobalScopes()->where('visit_id', $visit->id)
            ->whereIn('status', $insured ? ['pending'] : ['pending', 'invoiced'])->exists()
            ? 'There are charges to settle at Billing.'
            : null;
    }

    public function handle(User $actor, Visit $visit, Request $request): void
    {
        DB::transaction(function () use ($actor, $visit, $request): void {
            $locked = Visit::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->whereKey($visit->getKey())
                ->where('status', 'open')
                ->lockForUpdate()
                ->firstOrFail();

            if (($reason = $this->blocker($locked)) !== null) {
                throw ValidationException::withMessages(['visit' => $reason]);
            }

            $locked->forceFill(['status' => 'closed', 'closed_at' => now()])->save();
            QueueEntry::withoutGlobalScopes()->where('visit_id', $locked->id)
                ->update(['status' => 'completed', 'handover_note' => null]);
            $this->recordAuditEvent->handle($actor, 'visits.closed', $request, $locked, []);
        });
    }
}
