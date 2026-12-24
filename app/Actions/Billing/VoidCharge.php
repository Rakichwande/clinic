<?php

namespace App\Actions\Billing;

use App\Actions\Audit\RecordAuditEvent;
use App\Actions\Laboratory\RouteLabPatient;
use App\Models\Charge;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Voids a charge that has not been invoiced yet. */
class VoidCharge
{
    public function __construct(
        private RecordAuditEvent $recordAuditEvent,
        private ReverseChargeSource $reverseSource,
        private RouteLabPatient $routeLabPatient,
    ) {}

    public function handle(User $actor, Charge $charge, string $reason, Request $request): void
    {
        DB::transaction(function () use ($actor, $charge, $reason, $request): void {
            $visit = Visit::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->whereKey($charge->visit_id)
                ->lockForUpdate()
                ->firstOrFail();
            $locked = Charge::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->whereKey($charge->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages([
                    'reason' => 'Already invoiced or voided. Void the invoice item instead.',
                ]);
            }

            $this->reverseSource->handle($locked);
            $locked->update(['status' => 'void']);
            $this->recordAuditEvent->handle($actor, 'billing.charge_voided', $request, $locked, [
                'visit_id' => $visit->id,
                'reason' => $reason,
            ]);
            $this->routeLabPatient->handle($visit);
        }, attempts: 3);
    }
}
