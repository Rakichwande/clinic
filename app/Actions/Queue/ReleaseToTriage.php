<?php

namespace App\Actions\Queue;

use App\Models\Charge;
use App\Models\QueueEntry;
use App\Models\Visit;

/** Sends a cash patient on to their triage room once the consultation fee is fully paid. */
class ReleaseToTriage
{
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

        $fees = Charge::withoutGlobalScopes()
            ->where('facility_id', $visit->facility_id)
            ->where('visit_id', $visit->id)
            ->where('charge_source_type', 'consultation');

        if (! (clone $fees)->where('status', 'paid')->exists()
            || (clone $fees)->whereIn('status', ['pending', 'invoiced'])->exists()) {
            return;
        }

        $entry->update([
            'from_room_id' => $entry->room_id,
            'room_id' => $entry->destination_room_id,
            'destination_room_id' => null,
            'status' => 'waiting',
            'arrived_at' => now(),
        ]);
    }
}
