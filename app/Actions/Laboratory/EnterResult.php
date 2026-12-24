<?php

namespace App\Actions\Laboratory;

use App\Actions\Audit\RecordAuditEvent;
use App\Models\LabResult;
use App\Models\Order;
use App\Models\TestComponent;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EnterResult
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    /**
     * @param  array{component_id: string, result_value: string, notes?: string|null, interpretation?: string|null, is_anomalous?: bool}  $data
     */
    public function handle(
        User $actor,
        Order $order,
        string $branchId,
        array $data,
        Request $request,
    ): LabResult {
        return DB::transaction(function () use ($actor, $order, $branchId, $data, $request): LabResult {
            $lockedOrder = Order::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('branch_id', $branchId)
                ->whereKey($order->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->status !== 'sample_collected' || $lockedOrder->sample_collected_at === null) {
                throw ValidationException::withMessages([
                    'order' => 'A sample must be collected before entering a result.',
                ]);
            }

            $component = TestComponent::query()
                ->where('facility_id', $actor->facility_id)
                ->where('service_id', $lockedOrder->service_id)
                ->where('is_active', true)
                ->whereKey($data['component_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $result = LabResult::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('order_id', $lockedOrder->id)
                ->where('test_component_id', $component->id)
                ->lockForUpdate()
                ->first();

            if ($result?->approved_at !== null) {
                throw ValidationException::withMessages([
                    'result_value' => 'Approved results cannot be changed.',
                ]);
            }

            $resultData = [
                'result_value' => $data['result_value'],
                'notes' => $data['notes'] ?? null,
                'interpretation' => $data['interpretation'] ?? null,
                'is_anomalous' => $data['is_anomalous'] ?? false,
                'entered_by' => $actor->id,
                'entered_at' => now(),
            ];

            if ($result === null) {
                $result = LabResult::create([
                    'facility_id' => $actor->facility_id,
                    'order_id' => $lockedOrder->id,
                    'test_component_id' => $component->id,
                    ...$resultData,
                ]);
            } else {
                $result->update($resultData);
            }

            $this->recordAuditEvent->handle(
                $actor,
                'laboratory.result_entered',
                $request,
                $result,
                [
                    'order_id' => $lockedOrder->id,
                    'test_component_id' => $component->id,
                ],
            );

            return $result;
        });
    }
}
