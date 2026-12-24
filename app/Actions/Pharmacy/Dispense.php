<?php

namespace App\Actions\Pharmacy;

use App\Actions\Audit\RecordAuditEvent;
use App\Models\Batch;
use App\Models\Prescription;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Dispense
{
    public function __construct(private RecordAuditEvent $recordAuditEvent, private BilledForDispensing $billed) {}

    /**
     * @return Collection<int, StockMovement>
     */
    public function handle(
        User $actor,
        Prescription $prescription,
        string $branchId,
        Request $request,
    ): Collection {
        return DB::transaction(function () use ($actor, $prescription, $branchId, $request): Collection {
            $lockedPrescription = Prescription::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('branch_id', $branchId)
                ->whereKey($prescription->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPrescription->status !== 'prescribed') {
                throw ValidationException::withMessages([
                    'prescription' => 'Only prescriptions awaiting dispensing can be dispensed.',
                ]);
            }

            if ($lockedPrescription->product_id === null || $lockedPrescription->quantity === null) {
                throw ValidationException::withMessages([
                    'prescription' => 'Only stock prescriptions with a recorded quantity can be dispensed.',
                ]);
            }

            $visit = Visit::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->whereKey($lockedPrescription->visit_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($visit->status !== 'open' || ! $this->billed->check($visit, $lockedPrescription)) {
                throw ValidationException::withMessages([
                    'prescription' => 'This medicine has no receipt or invoice, so it cannot be dispensed.',
                ]);
            }

            $quantityToDispense = StockQuantity::toMilliunits((string) $lockedPrescription->quantity);

            if ($quantityToDispense < 1 || $quantityToDispense > StockQuantity::MAX_MILLIUNITS) {
                throw ValidationException::withMessages([
                    'prescription' => 'The prescription quantity is not valid for dispensing.',
                ]);
            }

            $product = Product::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->whereKey($lockedPrescription->product_id)
                ->lockForUpdate()
                ->firstOrFail();

            $batches = Batch::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('product_id', $product->id)
                ->whereDate('expiry_date', '>=', today())
                ->where('quantity_on_hand', '>', 0)
                ->orderBy('expiry_date')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $remainingQuantity = $quantityToDispense;
            /** @var list<array{batch: Batch, before: int, dispensed: int}> $allocations */
            $allocations = [];

            foreach ($batches as $batch) {
                $quantityBefore = StockQuantity::toMilliunits((string) $batch->quantity_on_hand);
                $quantityDispensed = min($quantityBefore, $remainingQuantity);

                if ($quantityDispensed < 1) {
                    continue;
                }

                $allocations[] = [
                    'batch' => $batch,
                    'before' => $quantityBefore,
                    'dispensed' => $quantityDispensed,
                ];
                $remainingQuantity -= $quantityDispensed;

                if ($remainingQuantity === 0) {
                    break;
                }
            }

            if ($remainingQuantity > 0) {
                throw ValidationException::withMessages([
                    'prescription' => 'There is not enough unexpired stock to fill this prescription.',
                ]);
            }

            $occurredAt = now();
            $movementIds = [];
            /** @var Collection<int, StockMovement> $movements */
            $movements = new Collection;

            foreach ($allocations as $allocation) {
                $batch = $allocation['batch'];
                $quantityBefore = StockQuantity::fromMilliunits($allocation['before']);
                $quantityChange = StockQuantity::fromMilliunits(-$allocation['dispensed']);
                $quantityAfter = StockQuantity::fromMilliunits(
                    $allocation['before'] - $allocation['dispensed'],
                );

                $batch->update([
                    'quantity_on_hand' => $quantityAfter,
                ]);

                $movement = StockMovement::create([
                    'facility_id' => $actor->facility_id,
                    'batch_id' => $batch->id,
                    'prescription_id' => $lockedPrescription->id,
                    'performed_by' => $actor->id,
                    'movement_type' => 'dispense',
                    'quantity_change' => $quantityChange,
                    'quantity_before' => $quantityBefore,
                    'quantity_after' => $quantityAfter,
                    'unit_cost' => $batch->unit_cost,
                    'reason' => 'Prescription dispensed',
                    'occurred_at' => $occurredAt,
                ]);

                $movements->push($movement);
                $movementIds[] = $movement->id;
            }

            $lockedPrescription->update(['status' => 'dispensed']);

            $this->recordAuditEvent->handle(
                $actor,
                'pharmacy.prescription_dispensed',
                $request,
                $lockedPrescription,
                [
                    'product_id' => $product->id,
                    'quantity' => StockQuantity::fromMilliunits($quantityToDispense),
                    'stock_movement_ids' => $movementIds,
                ],
            );

            return $movements;
        }, attempts: 3);
    }
}
