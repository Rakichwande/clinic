<?php

namespace App\Actions\Queue;

use App\Actions\Pharmacy\BilledForDispensing;
use App\Models\Prescription;
use App\Models\QueueEntry;
use App\Models\Room;

/** Patients the doctor has finished with who are now at this cashier or pharmacy. */
class PatientsInRoom
{
    public function __construct(private BilledForDispensing $billed) {}

    /** @return array<int, array<string, mixed>> */
    public function handle(?Room $room): array
    {
        if ($room === null) {
            return [];
        }

        return QueueEntry::query()
            ->where('room_id', $room->id)
            ->where('status', 'consulted')
            ->whereNull('return_room_id')
            ->with(['visit', 'patient:id,facility_id,branch_id,patient_number,name'])
            ->orderByDesc('emergency')
            ->orderBy('queued_at')
            ->get()
            ->map(fn (QueueEntry $entry): array => [
                'visit_id' => $entry->visit_id,
                'name' => $entry->patient->name,
                'patient_number' => $entry->patient->patient_number,
                'emergency' => $entry->emergency,
                'note' => $entry->handover_note,
                'outside' => Prescription::query()
                    ->where('visit_id', $entry->visit_id)
                    ->whereNull('product_id')
                    ->where('status', '!=', 'cancelled')
                    ->get()
                    ->map(fn (Prescription $line): array => [
                        'medicine' => $line->external_name,
                        'url' => route('visits.prescriptions.print', [$entry->visit_id, $line->id]),
                    ])
                    ->all(),
                'lines' => Prescription::query()
                    ->where('visit_id', $entry->visit_id)
                    ->whereNotNull('product_id')
                    ->where('status', '!=', 'cancelled')
                    ->with('product:id,facility_id,name,unit')
                    ->get()
                    ->map(fn (Prescription $line): array => [
                        'id' => $line->id,
                        'medicine' => $line->product->name,
                        'quantity' => (float) $line->quantity.' '.$line->product->unit,
                        'directions' => "{$line->dose}, {$line->frequency}, {$line->duration}",
                        'dispensed' => $line->status === 'dispensed',
                        'billed' => $this->billed->check($entry->visit, $line),
                    ])
                    ->all(),
            ])
            ->all();
    }
}
