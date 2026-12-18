<?php

namespace App\Actions\Pharmacy;

use App\Actions\Audit\RecordAuditEvent;
use App\Models\Batch;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ReceiveStock
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    /**
     * @param  array{
     *     product_id: string,
     *     batch_number: string,
     *     expiry_date: string,
     *     quantity: string,
     *     unit_cost?: string|null,
     *     reason?: string|null
     * }  $data
     */
    public function handle(User $actor, array $data, Request $request): StockMovement
    {
        if (is_string($data['batch_number'] ?? null)) {
            $data['batch_number'] = trim($data['batch_number']);
        }

        if (is_string($data['reason'] ?? null)) {
            $data['reason'] = trim($data['reason']);
        }

        if (is_string($data['unit_cost'] ?? null)) {
            $data['unit_cost'] = trim($data['unit_cost']);
            $data['unit_cost'] = $data['unit_cost'] === '' ? null : $data['unit_cost'];
        }

        $validated = Validator::make($data, [
            'product_id' => ['required', 'uuid'],
            'batch_number' => ['required', 'string', 'max:255'],
            'expiry_date' => ['required', 'date_format:Y-m-d'],
            'quantity' => ['required', 'string', 'regex:/\A\d{1,9}(?:\.\d{1,3})?\z/'],
            'unit_cost' => ['nullable', 'string', 'regex:/\A\d{1,10}(?:\.\d{1,2})?\z/'],
            'reason' => ['nullable', 'string', 'max:5000'],
        ])->validate();

        $receivedQuantity = StockQuantity::toMilliunits((string) $validated['quantity']);

        if ($receivedQuantity < 1) {
            throw ValidationException::withMessages([
                'quantity' => 'Received quantity must be greater than zero.',
            ]);
        }

        $receivedQuantity = StockQuantity::fromMilliunits($receivedQuantity);
        $unitCost = $this->normalizeCost($validated['unit_cost'] ?? null);

        return DB::transaction(function () use (
            $actor,
            $validated,
            $receivedQuantity,
            $unitCost,
            $request,
        ): StockMovement {
            $product = Product::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->whereKey($validated['product_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $batch = Batch::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('product_id', $product->id)
                ->where('batch_number', $validated['batch_number'])
                ->lockForUpdate()
                ->first();

            if ($batch === null) {
                $batch = Batch::create([
                    'facility_id' => $actor->facility_id,
                    'product_id' => $product->id,
                    'batch_number' => $validated['batch_number'],
                    'expiry_date' => $validated['expiry_date'],
                    'quantity_on_hand' => '0.000',
                    'unit_cost' => null,
                ]);
            } elseif ($batch->expiry_date->toDateString() !== $validated['expiry_date']) {
                throw ValidationException::withMessages([
                    'batch_number' => 'The existing batch has a different expiry date.',
                ]);
            }

            $quantityBeforeMilliunits = StockQuantity::toMilliunits((string) $batch->quantity_on_hand);
            $receivedQuantityMilliunits = StockQuantity::toMilliunits($receivedQuantity);
            $quantityAfterMilliunits = $quantityBeforeMilliunits + $receivedQuantityMilliunits;

            if ($quantityAfterMilliunits > StockQuantity::MAX_MILLIUNITS) {
                throw ValidationException::withMessages([
                    'quantity' => 'The receipt exceeds the maximum supported batch quantity.',
                ]);
            }

            $quantityBefore = StockQuantity::fromMilliunits($quantityBeforeMilliunits);
            $quantityAfter = StockQuantity::fromMilliunits($quantityAfterMilliunits);
            $batchUnitCost = $this->weightedAverageUnitCost(
                $quantityBeforeMilliunits,
                $batch->unit_cost,
                $receivedQuantityMilliunits,
                $unitCost,
            );

            $batch->update([
                'quantity_on_hand' => $quantityAfter,
                'unit_cost' => $batchUnitCost,
            ]);

            $movement = StockMovement::create([
                'facility_id' => $actor->facility_id,
                'batch_id' => $batch->id,
                'performed_by' => $actor->id,
                'movement_type' => 'receipt',
                'quantity_change' => $receivedQuantity,
                'quantity_before' => $quantityBefore,
                'quantity_after' => $quantityAfter,
                'unit_cost' => $unitCost,
                'reason' => $validated['reason'] ?? null,
                'occurred_at' => now(),
            ]);

            $this->recordAuditEvent->handle(
                $actor,
                'pharmacy.stock_received',
                $request,
                $movement,
                [
                    'batch_id' => $batch->id,
                    'product_id' => $product->id,
                    'quantity_change' => $receivedQuantity,
                    'quantity_after' => $quantityAfter,
                ],
            );

            return $movement;
        }, attempts: 3);
    }

    private function normalizeCost(?string $cost): ?string
    {
        if ($cost === null) {
            return null;
        }

        [$whole, $fraction] = array_pad(explode('.', $cost, 2), 2, '0');

        return ((int) $whole).'.'.str_pad(substr($fraction, 0, 2), 2, '0');
    }

    private function weightedAverageUnitCost(
        int $existingQuantity,
        ?string $existingUnitCost,
        int $receivedQuantity,
        ?string $receivedUnitCost,
    ): ?string {
        if ($existingQuantity === 0) {
            return $receivedUnitCost;
        }

        if ($existingUnitCost === null || $receivedUnitCost === null) {
            return null;
        }

        $totalQuantity = StockQuantity::fromMilliunits($existingQuantity + $receivedQuantity);

        return (string) BigDecimal::of($existingUnitCost)
            ->multipliedBy(StockQuantity::fromMilliunits($existingQuantity))
            ->plus(
                BigDecimal::of($receivedUnitCost)
                    ->multipliedBy(StockQuantity::fromMilliunits($receivedQuantity)),
            )
            ->dividedBy($totalQuantity, 2, RoundingMode::HalfUp);
    }
}
