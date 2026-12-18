<?php

namespace App\Actions\Pharmacy;

use App\Actions\Audit\RecordAuditEvent;
use App\Models\Batch;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class AdjustStock
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    /**
     * @param  array{quantity_on_hand: string, reason: string}  $data
     */
    public function handle(
        User $actor,
        Batch $batch,
        array $data,
        Request $request,
    ): StockMovement {
        if (is_string($data['reason'] ?? null)) {
            $data['reason'] = trim($data['reason']);
        }

        $validated = Validator::make($data, [
            'quantity_on_hand' => ['required', 'string', 'regex:/\A\d{1,9}(?:\.\d{1,3})?\z/'],
            'reason' => ['required', 'string', 'max:5000'],
        ])->validate();

        $quantityAfterMilliunits = StockQuantity::toMilliunits((string) $validated['quantity_on_hand']);

        return DB::transaction(function () use (
            $actor,
            $batch,
            $validated,
            $quantityAfterMilliunits,
            $request,
        ): StockMovement {
            $lockedBatch = Batch::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->whereKey($batch->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $quantityBeforeMilliunits = StockQuantity::toMilliunits((string) $lockedBatch->quantity_on_hand);
            $quantityChangeMilliunits = $quantityAfterMilliunits - $quantityBeforeMilliunits;

            if ($quantityChangeMilliunits === 0) {
                throw ValidationException::withMessages([
                    'quantity_on_hand' => 'The counted quantity matches the current stock.',
                ]);
            }

            $quantityBefore = StockQuantity::fromMilliunits($quantityBeforeMilliunits);
            $quantityChange = StockQuantity::fromMilliunits($quantityChangeMilliunits);
            $quantityAfter = StockQuantity::fromMilliunits($quantityAfterMilliunits);

            $lockedBatch->update([
                'quantity_on_hand' => $quantityAfter,
            ]);

            $movement = StockMovement::create([
                'facility_id' => $actor->facility_id,
                'batch_id' => $lockedBatch->id,
                'performed_by' => $actor->id,
                'movement_type' => 'adjustment',
                'quantity_change' => $quantityChange,
                'quantity_before' => $quantityBefore,
                'quantity_after' => $quantityAfter,
                'unit_cost' => $lockedBatch->unit_cost,
                'reason' => $validated['reason'],
                'occurred_at' => now(),
            ]);

            $this->recordAuditEvent->handle(
                $actor,
                'pharmacy.stock_adjusted',
                $request,
                $movement,
                [
                    'batch_id' => $lockedBatch->id,
                    'quantity_change' => $quantityChange,
                    'quantity_before' => $quantityBefore,
                    'quantity_after' => $quantityAfter,
                ],
            );

            return $movement;
        }, attempts: 3);
    }
}
