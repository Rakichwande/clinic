<?php

namespace App\Actions\Queue;

use App\Models\QueueEntry;
use App\Models\Room;
use App\Models\Visit;

/** Releases a cash patient from the cashier once the consultation fee is fully paid. */
class ReleaseToTriage
{
    public function __construct(private ConsultationFeeGate $gate) {}

    public function handle(Visit $visit): void
    {
        $entry = QueueEntry::withoutGlobalScopes()
            ->where('facility_id', $visit->facility_id)
            ->where('visit_id', $visit->id)
            ->where('status', 'awaiting_payment')
            ->lockForUpdate()
            ->first();

        if ($entry === null) {
            return;
        }

        if ($this->gate->blocks($visit)) {
            return;
        }

        // Without a room chosen at reception, the patient waits on the queue for one.
        $receptionRoomId = Room::withoutGlobalScopes()
            ->where('facility_id', $visit->facility_id)
            ->where('branch_id', $visit->branch_id)
            ->where('type', 'reception')
            ->where('is_active', true)
            ->orderBy('name')
            ->value('id');

        $entry->update([
            'from_room_id' => $entry->room_id,
            'room_id' => $entry->destination_room_id ?? $receptionRoomId,
            'destination_room_id' => null,
            'status' => 'waiting',
            'arrived_at' => now(),
        ]);
    }
}
