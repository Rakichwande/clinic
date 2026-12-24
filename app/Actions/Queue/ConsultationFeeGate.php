<?php

namespace App\Actions\Queue;

use App\Models\Charge;
use App\Models\Payer;
use App\Models\Visit;

/** The one rule for who must pay before triage. */
class ConsultationFeeGate
{
    /** True while a cash, non-emergency visit still owes its consultation fee. */
    public function blocks(Visit $visit): bool
    {
        if (! $this->applies($visit)) {
            return false;
        }

        $fees = Charge::withoutGlobalScopes()
            ->where('facility_id', $visit->facility_id)
            ->where('visit_id', $visit->id)
            ->where('charge_source_type', 'consultation');

        return ! (clone $fees)->where('status', 'paid')->exists()
            || (clone $fees)->whereIn('status', ['pending', 'invoiced'])->exists();
    }

    /** Insured patients and emergencies never stop at the cashier. */
    public function applies(Visit $visit): bool
    {
        return ! $visit->emergency
            && ($visit->payer_id === null || Payer::withoutGlobalScopes()
                ->where('facility_id', $visit->facility_id)
                ->whereKey($visit->payer_id)
                ->value('type') !== 'sponsor');
    }
}
