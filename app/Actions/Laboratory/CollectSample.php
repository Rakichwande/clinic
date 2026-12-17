<?php

namespace App\Actions\Laboratory;

use App\Actions\Audit\RecordAuditEvent;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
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
    ): Order {
        return DB::transaction(function () use ($actor, $order, $branchId, $request): Order {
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

            $lockedOrder->update([
                'status' => 'sample_collected',
                'sample_collected_by' => $actor->id,
                'sample_collected_at' => now(),
            ]);

            $this->recordAuditEvent->handle(
                $actor,
                'laboratory.sample_collected',
                $request,
                $lockedOrder,
                [
                    'visit_id' => $lockedOrder->visit_id,
                    'service_id' => $lockedOrder->service_id,
                ],
            );

            return $lockedOrder;
        });
    }
}
