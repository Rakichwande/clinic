<?php

namespace App\Actions\Prescriptions;

use App\Actions\Audit\RecordAuditEvent;
use App\Actions\Pharmacy\StockAvailability;
use App\Actions\Visits\CreateChargeForVisit;
use App\Models\Batch;
use App\Models\Prescription;
use App\Models\Product;
use App\Models\QueueEntry;
use App\Models\Service;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Prescribe
{
    public function __construct(private RecordAuditEvent $recordAuditEvent, private CreateChargeForVisit $createCharge, private StockAvailability $stock) {}

    /**
     * @param  array{
     *     source: 'stock'|'external',
     *     product_id?: string,
     *     external_name?: string,
     *     dose: string,
     *     route: string,
     *     frequency: string,
     *     duration: string,
     *     quantity: string|int|float,
     *     instructions?: string|null
     * }  $data
     */
    public function handle(
        User $actor,
        Visit $visit,
        string $branchId,
        array $data,
        Request $request,
    ): Prescription {
        return DB::transaction(function () use ($actor, $visit, $branchId, $data, $request): Prescription {
            $lockedVisit = Visit::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('branch_id', $branchId)
                ->whereKey($visit->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedVisit->status !== 'open') {
                throw ValidationException::withMessages([
                    'visit' => 'A prescription can only be added to an open visit.',
                ]);
            }

            $queueEntry = QueueEntry::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('branch_id', $branchId)
                ->where('visit_id', $lockedVisit->id)
                ->where('status', 'consulted')
                ->lockForUpdate()
                ->first();

            if ($queueEntry === null) {
                throw ValidationException::withMessages([
                    'visit' => 'A prescription can only be added after a consultation.',
                ]);
            }

            $product = null;
            $externalName = null;

            if ($data['source'] === 'stock') {
                $product = Product::withoutGlobalScopes()
                    ->where('facility_id', $actor->facility_id)
                    ->where('is_active', true)
                    ->whereKey($data['product_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $unexpiredBatches = Batch::withoutGlobalScopes()
                    ->where('facility_id', $actor->facility_id)
                    ->where('product_id', $product->id)
                    ->whereDate('expiry_date', '>=', today())
                    ->where('quantity_on_hand', '>', 0)
                    ->orderBy('expiry_date')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get(['id', 'quantity_on_hand']);

                $availableQuantityInMilliunits = $unexpiredBatches->sum(
                    fn (Batch $batch): int => $this->quantityInMilliunits((string) $batch->quantity_on_hand),
                );

                if ($availableQuantityInMilliunits < $this->quantityInMilliunits((string) $data['quantity'])
                    || $this->stock->free($actor->facility_id, $product->id) < (float) $data['quantity']) {
                    throw ValidationException::withMessages([
                        'product_id' => 'The selected medicine does not have enough in-stock, unexpired quantity.',
                    ]);
                }

                // Charges count whole units, and nothing is prescribed from stock without a price.
                if ($this->quantityInMilliunits((string) $data['quantity']) % 1000 !== 0) {
                    throw ValidationException::withMessages([
                        'quantity' => 'Stock medicines are billed in whole units.',
                    ]);
                }

                if ($product->service_id === null
                    || $this->createCharge->currentPrice($actor->facility_id, $lockedVisit, $product->service_id) === null) {
                    throw ValidationException::withMessages([
                        'product_id' => 'No current price is set for this medicine. Ask an administrator to add one.',
                    ]);
                }
            } else {
                $externalName = trim($data['external_name']);
            }

            $prescription = Prescription::create([
                'facility_id' => $actor->facility_id,
                'branch_id' => $branchId,
                'visit_id' => $lockedVisit->id,
                'patient_id' => $lockedVisit->patient_id,
                'prescriber_id' => $actor->id,
                'product_id' => $product?->id,
                'external_name' => $externalName,
                'dose' => $data['dose'],
                'route' => $data['route'],
                'frequency' => $data['frequency'],
                'duration' => $data['duration'],
                'quantity' => $data['quantity'],
                'instructions' => $data['instructions'] ?? null,
                'status' => 'prescribed',
                'prescribed_at' => now(),
            ]);

            if ($product !== null) {
                $this->createCharge->handle(
                    $actor,
                    $lockedVisit,
                    Service::withoutGlobalScopes()->where('facility_id', $actor->facility_id)->findOrFail($product->service_id),
                    'prescription',
                    $prescription->id,
                    $request,
                    (int) $data['quantity'],
                );
            }

            $this->recordAuditEvent->handle(
                $actor,
                'prescriptions.created',
                $request,
                $prescription,
                [
                    'visit_id' => $lockedVisit->id,
                    'external' => $product === null,
                ],
            );

            return $prescription;
        });
    }

    private function quantityInMilliunits(string $quantity): int
    {
        [$whole, $fraction] = array_pad(explode('.', $quantity, 2), 2, '0');

        return ((int) $whole * 1000) + (int) str_pad(substr($fraction, 0, 3), 3, '0');
    }
}
