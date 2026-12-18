<?php

namespace App\Actions\Billing;

use App\Actions\Audit\RecordAuditEvent;
use App\Models\CashShift;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CloseCashShift
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    /**
     * @param  array{counted_ssp: string, counted_usd: string, notes?: string|null}  $data
     */
    public function handle(
        User $actor,
        CashShift $shift,
        array $data,
        Request $request,
    ): CashShift {
        $countedSsp = $this->normalizeAmount((string) $data['counted_ssp']);
        $countedUsd = $this->normalizeAmount((string) $data['counted_usd']);
        $notes = is_string($data['notes'] ?? null) ? trim($data['notes']) : null;

        return DB::transaction(function () use (
            $actor,
            $shift,
            $countedSsp,
            $countedUsd,
            $notes,
            $request,
        ): CashShift {
            $lockedShift = CashShift::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->whereKey($shift->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedShift->status !== 'open') {
                throw ValidationException::withMessages([
                    'shift' => 'This cash shift is already closed.',
                ]);
            }

            $cashPayments = Payment::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('cash_shift_id', $lockedShift->id)
                ->where('method', 'cash')
                ->lockForUpdate()
                ->get();

            $sspMinorUnits = BillingAmount::toMinorUnits((string) $lockedShift->opening_ssp);
            $usdMinorUnits = BillingAmount::toMinorUnits((string) $lockedShift->opening_usd);

            foreach ($cashPayments as $payment) {
                $amountMinorUnits = BillingAmount::toMinorUnits((string) $payment->amount);

                if ($payment->currency === 'SSP') {
                    $sspMinorUnits += $amountMinorUnits;
                } elseif ($payment->currency === 'USD') {
                    $usdMinorUnits += $amountMinorUnits;
                }
            }

            $expectedSsp = BillingAmount::fromMinorUnits($sspMinorUnits);
            $expectedUsd = BillingAmount::fromMinorUnits($usdMinorUnits);
            $countedSspMinorUnits = BillingAmount::toMinorUnits($countedSsp);
            $countedUsdMinorUnits = BillingAmount::toMinorUnits($countedUsd);

            $lockedShift->update([
                'closed_by' => $actor->id,
                'status' => 'closed',
                'expected_ssp' => $expectedSsp,
                'expected_usd' => $expectedUsd,
                'counted_ssp' => $countedSsp,
                'counted_usd' => $countedUsd,
                'variance_ssp' => $this->signedMinorAmount($countedSspMinorUnits - $sspMinorUnits),
                'variance_usd' => $this->signedMinorAmount($countedUsdMinorUnits - $usdMinorUnits),
                'closed_at' => now(),
                'notes' => $notes === '' ? null : $notes,
            ]);

            $this->recordAuditEvent->handle(
                $actor,
                'billing.cash_shift_closed',
                $request,
                $lockedShift,
                [
                    'branch_id' => $lockedShift->branch_id,
                    'expected_ssp' => $expectedSsp,
                    'expected_usd' => $expectedUsd,
                    'counted_ssp' => $countedSsp,
                    'counted_usd' => $countedUsd,
                    'variance_ssp' => $lockedShift->variance_ssp,
                    'variance_usd' => $lockedShift->variance_usd,
                ],
            );

            return $lockedShift;
        }, attempts: 3);
    }

    private function normalizeAmount(string $amount): string
    {
        $amount = trim($amount);

        if (preg_match('/\A\d{1,10}(?:\.\d{1,2})?\z/', $amount) !== 1) {
            throw ValidationException::withMessages([
                'counted' => 'Counted balances must be valid SSP and USD amounts.',
            ]);
        }

        return BillingAmount::fromMinorUnits(BillingAmount::toMinorUnits($amount));
    }

    private function signedMinorAmount(int $minorUnits): string
    {
        $absolute = abs($minorUnits);
        $amount = sprintf('%d.%02d', intdiv($absolute, 100), $absolute % 100);

        return $minorUnits < 0 ? '-'.$amount : $amount;
    }
}
