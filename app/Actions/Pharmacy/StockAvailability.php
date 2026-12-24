<?php

namespace App\Actions\Pharmacy;

use App\Models\Batch;
use App\Models\Charge;
use App\Models\Prescription;

/** Stock that can still be promised: unexpired stock less lines already billed and not yet dispensed. */
class StockAvailability
{
    public function free(string $facilityId, string $productId): float
    {
        $onHand = Batch::withoutGlobalScopes()
            ->where('facility_id', $facilityId)
            ->where('product_id', $productId)
            ->whereDate('expiry_date', '>=', today())
            ->sum('quantity_on_hand');

        $held = Prescription::withoutGlobalScopes()
            ->where('facility_id', $facilityId)
            ->where('product_id', $productId)
            ->where('status', 'prescribed')
            ->whereIn('id', Charge::withoutGlobalScopes()
                ->where('facility_id', $facilityId)
                ->where('charge_source_type', 'prescription')
                ->whereIn('status', ['invoiced', 'paid'])
                ->select('charge_source_id'))
            ->sum('quantity');

        return max(0, round((float) $onHand - (float) $held, 3));
    }
}
