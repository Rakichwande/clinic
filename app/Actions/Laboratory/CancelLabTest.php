<?php

namespace App\Actions\Laboratory;

use App\Actions\Audit\RecordAuditEvent;
use App\Models\Charge;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Removes a test picked by mistake. The order and its charge are kept, marked cancelled and voided. */
class CancelLabTest
{
    public function __construct(private RouteLabPatient $routeLabPatient, private RecordAuditEvent $recordAuditEvent) {}

    public function handle(User $actor, Order $order, string $branchId, Request $request): void
    {
        DB::transaction(function () use ($actor, $order, $branchId, $request): void {
            $locked = Order::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('branch_id', $branchId)
                ->whereKey($order->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $charge = Charge::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('charge_source_type', 'test_order')
                ->where('charge_source_id', $locked->id)
                ->lockForUpdate()
                ->first();

            if ($locked->status !== 'ordered' || ($charge !== null && $charge->status !== 'pending')) {
                throw ValidationException::withMessages([
                    'order' => 'This test is already billed or sampled. Ask the cashier to void it.',
                ]);
            }

            $locked->update(['status' => 'cancelled']);
            $charge?->update(['status' => 'voided']);

            $this->recordAuditEvent->handle($actor, 'laboratory.test_cancelled', $request, $locked, [
                'visit_id' => $locked->visit_id,
                'service_id' => $locked->service_id,
            ]);

            $this->routeLabPatient->handle($locked->visit()->withoutGlobalScopes()->firstOrFail());
        });
    }
}
