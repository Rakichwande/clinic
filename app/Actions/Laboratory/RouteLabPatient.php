<?php

namespace App\Actions\Laboratory;

use App\Actions\Queue\LeastBusyRoom;
use App\Models\Charge;
use App\Models\Order;
use App\Models\Payer;
use App\Models\QueueEntry;
use App\Models\Room;
use App\Models\Visit;

/**
 * Puts a patient who was sent to the lab where they should physically be:
 * a cash payer with unpaid tests goes to the cashier, everyone else to the laboratory.
 * Sponsored (insured) patients and emergencies are never held for payment.
 */
class RouteLabPatient
{
    public function __construct(private LeastBusyRoom $leastBusyRoom) {}

    /** Returns the room type the patient is now queued at, or null if they are not on a lab visit. */
    public function handle(Visit $visit): ?string
    {
        $queueEntry = QueueEntry::withoutGlobalScopes()
            ->where('facility_id', $visit->facility_id)
            ->where('visit_id', $visit->id)
            ->whereNotNull('return_room_id')
            ->lockForUpdate()
            ->first();

        if ($queueEntry === null) {
            return null;
        }

        $type = $this->owesForTests($visit) ? 'billing' : 'laboratory';

        // Someone already in a room of the right type stays there.
        $room = Room::withoutGlobalScopes()
            ->where('branch_id', $visit->branch_id)
            ->where('type', $type)
            ->where('is_active', true)
            ->find($queueEntry->room_id)
            ?? $this->leastBusyRoom->handle($visit->facility_id, $visit->branch_id, $type);

        if ($room !== null && $queueEntry->room_id !== $room->id) {
            $queueEntry->update([
                'from_room_id' => $queueEntry->room_id,
                'room_id' => $room->id,
                'arrived_at' => now(),
            ]);
        }

        return $type;
    }

    public function owesForTests(Visit $visit): bool
    {
        if ($visit->emergency) {
            return false;
        }

        $payerType = $visit->payer_id === null
            ? 'cash'
            : Payer::withoutGlobalScopes()
                ->where('facility_id', $visit->facility_id)
                ->whereKey($visit->payer_id)
                ->value('type');

        if ($payerType === 'sponsor') {
            return false;
        }

        return Charge::withoutGlobalScopes()
            ->where('facility_id', $visit->facility_id)
            ->where('visit_id', $visit->id)
            ->where('charge_source_type', 'test_order')
            ->whereIn('status', ['pending', 'invoiced'])
            ->whereIn('charge_source_id', Order::withoutGlobalScopes()
                ->where('visit_id', $visit->id)
                ->where('status', 'ordered')
                ->select('id'))
            ->exists();
    }
}
