<?php

namespace App\Actions\Prescriptions;

use App\Actions\Audit\RecordAuditEvent;
use App\Models\Charge;
use App\Models\Prescription;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CancelPrescription
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    public function handle(User $actor, Prescription $prescription, Request $request): void
    {
        DB::transaction(function () use ($actor, $prescription, $request): void {
            $locked = Prescription::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->whereKey($prescription->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $charge = Charge::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('charge_source_type', 'prescription')
                ->where('charge_source_id', $locked->id)
                ->lockForUpdate()
                ->first();

            if ($locked->status !== 'prescribed' || ($charge !== null && ! in_array($charge->status, ['pending', 'void'], true))) {
                throw ValidationException::withMessages([
                    'prescription' => 'This medicine is already billed or issued. Ask the cashier to void it.',
                ]);
            }

            $locked->update(['status' => 'cancelled']);
            $charge?->update(['status' => 'void']);
            $this->recordAuditEvent->handle($actor, 'prescriptions.cancelled', $request, $locked, [
                'visit_id' => $locked->visit_id,
            ]);
        });
    }
}
