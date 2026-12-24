<?php

namespace App\Actions\Pharmacy;

use App\Models\Charge;
use App\Models\Payer;
use App\Models\Prescription;
use App\Models\Visit;

/** A line may be dispensed on a receipt (cash) or an invoice (insured). */
class BilledForDispensing
{
    public function check(Visit $visit, Prescription $prescription): bool
    {
        $insured = $visit->payer_id !== null && Payer::withoutGlobalScopes()
            ->whereKey($visit->payer_id)
            ->value('type') === 'sponsor';

        return Charge::withoutGlobalScopes()
            ->where('facility_id', $visit->facility_id)
            ->where('visit_id', $visit->id)
            ->where('charge_source_type', 'prescription')
            ->where('charge_source_id', $prescription->id)
            ->whereIn('status', $insured ? ['invoiced', 'paid'] : ['paid'])
            ->exists();
    }
}
