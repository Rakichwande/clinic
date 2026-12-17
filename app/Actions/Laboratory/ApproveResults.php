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

class ApproveResults
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    public function handle(
        User $actor,
        Order $order,
        string $branchId,
        Request $request,
    ): Order {
        return DB::transaction(function () use ($actor, $order, $branchId, $request): Order {
            $lockedOrder = Order::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('branch_id', $branchId)
                ->whereKey($order->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->status !== 'sample_collected' || $lockedOrder->sample_collected_at === null) {
                throw ValidationException::withMessages([
                    'order' => 'Only collected samples can have results approved.',
                ]);
            }

            $componentIds = TestComponent::query()
                ->where('facility_id', $actor->facility_id)
                ->where('service_id', $lockedOrder->service_id)
                ->where('is_active', true)
                ->lockForUpdate()
                ->pluck('id');

            if ($componentIds->isEmpty()) {
                throw ValidationException::withMessages([
                    'order' => 'Configure active result components before approving this test.',
                ]);
            }

            $results = LabResult::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('order_id', $lockedOrder->id)
                ->lockForUpdate()
                ->get();

            if (
                $results->isEmpty()
                || $componentIds->diff($results->pluck('test_component_id'))->isNotEmpty()
            ) {
                throw ValidationException::withMessages([
                    'order' => 'Enter a result for every active component before approval.',
                ]);
            }

            if ($results->contains(fn (LabResult $result): bool => $result->approved_at !== null)) {
                throw ValidationException::withMessages([
                    'order' => 'This laboratory request has already been approved.',
                ]);
            }

            $approvedAt = now();

            $results->each(function (LabResult $result) use ($actor, $approvedAt): void {
                $result->update([
                    'approved_by' => $actor->id,
                    'approved_at' => $approvedAt,
                ]);
            });

            $lockedOrder->update(['status' => 'completed']);

            $this->recordAuditEvent->handle(
                $actor,
                'laboratory.results_approved',
                $request,
                $lockedOrder,
                [
                    'result_count' => $results->count(),
                ],
            );

            return $lockedOrder;
        });
    }
}
