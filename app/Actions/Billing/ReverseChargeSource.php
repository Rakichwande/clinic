<?php

namespace App\Actions\Billing;

use App\Models\Charge;
use App\Models\Order;
use App\Models\Prescription;
use Illuminate\Validation\ValidationException;

/** Cancels the work behind a charge that is being voided, and refuses once that work is done. */
class ReverseChargeSource
{
    /** Consultation fees are left alone: removing one would strand the patient at the cashier. */
    public const VOIDABLE = ['test_order', 'prescription', 'triage_procedure'];

    public function handle(Charge $charge): void
    {
        if (! in_array($charge->charge_source_type, self::VOIDABLE, true)) {
            throw ValidationException::withMessages(['reason' => 'This fee cannot be removed here.']);
        }

        [$model, $openStatus] = match ($charge->charge_source_type) {
            'test_order' => [Order::class, 'ordered'],
            'prescription' => [Prescription::class, 'prescribed'],
            default => [null, null],
        };

        if ($model === null) {
            return;
        }

        $source = $model::withoutGlobalScopes()
            ->where('facility_id', $charge->facility_id)
            ->whereKey($charge->charge_source_id)
            ->lockForUpdate()
            ->firstOrFail();

        if (! in_array($source->status, [$openStatus, 'cancelled'], true)) {
            throw ValidationException::withMessages([
                'reason' => 'The sample has been taken or the medicine issued, so this cannot be voided.',
            ]);
        }

        $source->update(['status' => 'cancelled']);
    }
}
