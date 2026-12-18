<?php

namespace App\Actions\Billing;

use App\Actions\Audit\RecordAuditEvent;
use App\Models\Branch;
use App\Models\CashShift;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OpenCashShift
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    /**
     * @param  array{opening_ssp: string, opening_usd: string, notes?: string|null}  $data
     */
    public function handle(
        User $actor,
        string $branchId,
        array $data,
        Request $request,
    ): CashShift {
        return DB::transaction(function () use ($actor, $branchId, $data, $request): CashShift {
            Branch::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->whereKey($branchId)
                ->lockForUpdate()
                ->firstOrFail();

            $existing = CashShift::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('branch_id', $branchId)
                ->where('status', 'open')
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                throw ValidationException::withMessages([
                    'shift' => 'A cash shift is already open for this branch.',
                ]);
            }

            $openingSsp = $this->normalizeAmount((string) $data['opening_ssp']);
            $openingUsd = $this->normalizeAmount((string) $data['opening_usd']);
            $notes = is_string($data['notes'] ?? null) ? trim($data['notes']) : null;

            $shift = CashShift::create([
                'facility_id' => $actor->facility_id,
                'branch_id' => $branchId,
                'opened_by' => $actor->id,
                'status' => 'open',
                'opening_ssp' => $openingSsp,
                'opening_usd' => $openingUsd,
                'opened_at' => now(),
                'notes' => $notes === '' ? null : $notes,
            ]);

            $this->recordAuditEvent->handle(
                $actor,
                'billing.cash_shift_opened',
                $request,
                $shift,
                [
                    'branch_id' => $branchId,
                    'opening_ssp' => $openingSsp,
                    'opening_usd' => $openingUsd,
                ],
            );

            return $shift;
        }, attempts: 3);
    }

    private function normalizeAmount(string $amount): string
    {
        $amount = trim($amount);

        if (preg_match('/\A\d{1,10}(?:\.\d{1,2})?\z/', $amount) !== 1) {
            throw ValidationException::withMessages([
                'opening' => 'Opening balances must be valid SSP and USD amounts.',
            ]);
        }

        return BillingAmount::fromMinorUnits(BillingAmount::toMinorUnits($amount));
    }
}
