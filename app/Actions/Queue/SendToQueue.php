<?php

namespace App\Actions\Queue;

use App\Actions\Audit\RecordAuditEvent;
use App\Models\Patient;
use App\Models\Payer;
use App\Models\QueueEntry;
use App\Models\Room;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SendToQueue
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    public function handle(User $actor, Visit $visit, string $branchId, Request $request, ?string $triageRoomId = null): QueueEntry
    {
        return DB::transaction(function () use ($actor, $visit, $branchId, $request, $triageRoomId): QueueEntry {
            $lockedVisit = Visit::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('branch_id', $branchId)
                ->whereKey($visit->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedVisit->status !== 'open') {
                throw ValidationException::withMessages([
                    'visit' => 'Only open visits can be sent to the queue.',
                ]);
            }

            if (QueueEntry::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('visit_id', $lockedVisit->id)
                ->exists()) {
                throw ValidationException::withMessages([
                    'visit' => 'This visit is already in the queue.',
                ]);
            }

            // Lock the patient so two desks cannot queue them at once.
            Patient::query()
                ->where('facility_id', $actor->facility_id)
                ->whereKey($lockedVisit->patient_id)
                ->lockForUpdate()
                ->firstOrFail();

            if (QueueEntry::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('patient_id', $lockedVisit->patient_id)
                ->where(fn ($query) => $query
                    ->whereIn('status', ['awaiting_payment', 'waiting', 'triaged'])
                    ->orWhereNotNull('return_room_id'))
                ->exists()) {
                throw ValidationException::withMessages([
                    'visit' => 'This patient is already in the queue.',
                ]);
            }

            $triageRoom = Room::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('branch_id', $branchId)
                ->where('type', 'triage')
                ->where('is_active', true)
                ->when($triageRoomId !== null, fn ($query) => $query->whereKey($triageRoomId))
                ->orderBy('name')
                ->orderBy('id')
                ->first();

            if ($triageRoom === null) {
                throw ValidationException::withMessages([
                    'visit' => 'No active Triage room is configured for this branch. Create and activate one before sending patients to the queue.',
                ]);
            }

            $receptionRoomId = Room::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('branch_id', $branchId)
                ->where('type', 'reception')
                ->where('is_active', true)
                ->orderBy('name')
                ->orderBy('id')
                ->value('id');

            // Cash patients pay at the cashier first. Insured patients and emergencies do not.
            $mustPay = ! $lockedVisit->emergency
                && ($lockedVisit->payer_id === null || Payer::withoutGlobalScopes()
                    ->where('facility_id', $actor->facility_id)
                    ->whereKey($lockedVisit->payer_id)
                    ->value('type') !== 'sponsor');

            $cashierRoomId = $mustPay
                ? Room::withoutGlobalScopes()
                    ->where('facility_id', $actor->facility_id)
                    ->where('branch_id', $branchId)
                    ->where('type', 'billing')
                    ->where('is_active', true)
                    ->orderBy('name')
                    ->value('id')
                : null;

            if ($mustPay && $cashierRoomId === null) {
                throw ValidationException::withMessages([
                    'visit' => 'No active cashier room is configured for this branch.',
                ]);
            }

            $queuedAt = now();

            $entry = QueueEntry::create([
                'facility_id' => $actor->facility_id,
                'branch_id' => $branchId,
                'visit_id' => $lockedVisit->id,
                'patient_id' => $lockedVisit->patient_id,
                'room_id' => $mustPay ? $cashierRoomId : $triageRoom->id,
                'from_room_id' => $receptionRoomId,
                'destination_room_id' => $mustPay ? $triageRoom->id : null,
                'status' => $mustPay ? 'awaiting_payment' : 'waiting',
                'emergency' => $lockedVisit->emergency,
                'queued_at' => $queuedAt,
                'arrived_at' => $queuedAt,
            ]);

            $this->recordAuditEvent->handle(
                $actor,
                'queue.sent',
                $request,
                $entry,
                ['emergency' => $entry->emergency],
            );

            return $entry;
        });
    }
}
