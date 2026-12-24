<?php

namespace App\Actions\Prescriptions;

use App\Actions\Audit\RecordAuditEvent;
use App\Models\Charge;
use App\Models\Prescription;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** The patient chooses to buy this line elsewhere: it leaves the bill and joins the outside report. */
class BuyOutside
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    public function handle(User $actor, Prescription $prescription, Request $request): void
    {
        DB::transaction(function () use ($actor, $prescription, $request): void {
            $locked = Prescription::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->whereKey($prescription->getKey())
                ->with('product')
                ->lockForUpdate()
                ->firstOrFail();
            $charge = Charge::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('charge_source_type', 'prescription')
                ->where('charge_source_id', $locked->id)
                ->lockForUpdate()
                ->first();

            if ($locked->status !== 'prescribed' || $locked->product === null || ($charge !== null && $charge->status !== 'pending')) {
                throw ValidationException::withMessages([
                    'visit' => 'This medicine is already invoiced or issued. Void it first.',
                ]);
            }

            $productId = $locked->product_id;
            $charge?->update(['status' => 'void']);
            $locked->update([
                'product_id' => null,
                'external_name' => trim($locked->product->name.' '.$locked->product->strength),
            ]);
            $this->recordAuditEvent->handle($actor, 'prescriptions.bought_outside', $request, $locked, [
                'visit_id' => $locked->visit_id,
                'product_id' => $productId,
            ]);
        });
    }
}
