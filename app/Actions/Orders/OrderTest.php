<?php

namespace App\Actions\Orders;

use App\Actions\Audit\RecordAuditEvent;
use App\Actions\Visits\CreateChargeForVisit;
use App\Models\Order;
use App\Models\QueueEntry;
use App\Models\Service;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderTest
{
    public function __construct(
        private CreateChargeForVisit $createChargeForVisit,
        private RecordAuditEvent $recordAuditEvent,
    ) {}

    /**
     * @param  array{service_id: string, clinical_notes?: string|null}  $data
     */
    public function handle(
        User $actor,
        Visit $visit,
        string $branchId,
        array $data,
        Request $request,
    ): Order {
        return DB::transaction(function () use ($actor, $visit, $branchId, $data, $request): Order {
            $lockedVisit = Visit::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('branch_id', $branchId)
                ->whereKey($visit->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedVisit->status !== 'open') {
                throw ValidationException::withMessages([
                    'visit' => 'A test can only be ordered during an open visit.',
                ]);
            }

            $queueEntry = QueueEntry::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('branch_id', $branchId)
                ->where('visit_id', $lockedVisit->id)
                // After a consultation, or while the patient is away at the lab.
                ->where(fn ($query) => $query
                    ->where('status', 'consulted')
                    ->orWhereNotNull('return_room_id'))
                ->lockForUpdate()
                ->first();

            if ($queueEntry === null) {
                throw ValidationException::withMessages([
                    'visit' => 'Tests can only be ordered after a consultation.',
                ]);
            }

            $service = Service::query()
                ->where('facility_id', $actor->facility_id)
                ->where('is_active', true)
                ->where('category', 'laboratory')
                ->whereKey($data['service_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $order = Order::create([
                'facility_id' => $actor->facility_id,
                'branch_id' => $branchId,
                'visit_id' => $lockedVisit->id,
                'patient_id' => $lockedVisit->patient_id,
                'service_id' => $service->id,
                'ordered_by' => $actor->id,
                'status' => 'ordered',
                'clinical_notes' => $data['clinical_notes'] ?? null,
                'ordered_at' => now(),
            ]);

            $this->createChargeForVisit->handle(
                $actor,
                $lockedVisit,
                $service,
                'test_order',
                $order->id,
                $request,
            );

            $this->recordAuditEvent->handle(
                $actor,
                'orders.test_ordered',
                $request,
                $order,
                [
                    'visit_id' => $lockedVisit->id,
                    'service_id' => $service->id,
                    'charge_source_id' => $order->id,
                ],
            );

            return $order;
        });
    }
}
