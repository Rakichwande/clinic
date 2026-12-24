<?php

namespace App\Actions\Laboratory;

use App\Actions\Audit\RecordAuditEvent;
use App\Models\Charge;
use App\Models\Order;
use App\Models\Payer;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CollectSample
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    public function handle(
        User $actor,
        Order $order,
        string $branchId,
        Request $request,
        array $sample = [],
    ): Order {
        return DB::transaction(function () use ($actor, $order, $branchId, $request, $sample): Order {
            $lockedOrder = Order::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('branch_id', $branchId)
                ->whereKey($order->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->status !== 'ordered' || $lockedOrder->sample_collected_at !== null) {
                throw ValidationException::withMessages([
                    'order' => 'This laboratory request is no longer awaiting sample collection.',
                ]);
            }

            $visit = Visit::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('branch_id', $branchId)
                ->whereKey($lockedOrder->visit_id)
                ->lockForUpdate()
                ->firstOrFail();

            $paymentStatus = 'exempt';
            $payerType = 'none';

            if (! $visit->emergency) {
                $payer = $visit->payer_id === null
                    ? null
                    : Payer::withoutGlobalScopes()
                        ->where('facility_id', $actor->facility_id)
                        ->whereKey($visit->payer_id)
                        ->lockForUpdate()
                        ->first();

                $payerType = $payer === null ? 'cash' : $payer->type;

                if ($payerType !== 'sponsor') {
                    $paidCharge = Charge::withoutGlobalScopes()
                        ->where('facility_id', $actor->facility_id)
                        ->where('visit_id', $visit->id)
                        ->where('charge_source_type', 'test_order')
                        ->where('charge_source_id', $lockedOrder->id)
                        ->where('status', 'paid')
                        ->lockForUpdate()
                        ->exists();

                    $paymentStatus = $paidCharge ? 'paid' : 'unpaid';

                    if (! $paidCharge) {
                        throw ValidationException::withMessages([
                            'order' => 'This laboratory test is held until the cash payment is recorded.',
                        ]);
                    }
                }
            } else {
                $paymentStatus = 'emergency';
                $payerType = $visit->payer_id === null
                    ? 'cash'
                    : Payer::withoutGlobalScopes()
                        ->where('facility_id', $actor->facility_id)
                        ->whereKey($visit->payer_id)
                        ->value('type') ?? 'cash';
            }

            $lockedOrder->update([
                'status' => 'sample_collected',
                'sample_collected_by' => $actor->id,
                'sample_collected_at' => $this->toAppTime($sample['collected_at'] ?? null) ?? now(),
                'specimen' => $sample['specimen'] ?? null,
                'sample_received_at' => $this->toAppTime($sample['received_at'] ?? null),
                'turnaround_time' => $sample['turnaround_time'] ?? null,
                'turnaround_unit' => $sample['turnaround_unit'] ?? null,
                'specimen_condition' => $sample['condition'] ?? null,
                'sample_tag' => $sample['tag'] ?? null,
            ]);

            $this->recordAuditEvent->handle(
                $actor,
                'laboratory.sample_collected',
                $request,
                $lockedOrder,
                [
                    'visit_id' => $lockedOrder->visit_id,
                    'service_id' => $lockedOrder->service_id,
                    'payment_status' => $paymentStatus,
                    'payer_type' => $payerType,
                ],
            );

            return $lockedOrder;
        });
    }

    private function toAppTime(?string $value): ?Carbon
    {
        return $value === null ? null : Carbon::parse($value)->setTimezone((string) config('app.timezone'));
    }
}
