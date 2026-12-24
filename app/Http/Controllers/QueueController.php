<?php

namespace App\Http\Controllers;

use App\Actions\Queue\AssignTriageRoom;
use App\Http\Requests\AssignTriageRoomRequest;
use App\Models\QueueEntry;
use App\Models\Room;
use App\Models\Service;
use App\Models\Visit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class QueueController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('queue.view');

        $branchId = $request->session()->get('branch_id');

        abort_unless(is_string($branchId), 403);

        $facilityId = $request->user()->facility_id;
        $queueEntries = QueueEntry::query()
            ->where('facility_id', $facilityId)
            ->where('branch_id', $branchId)
            ->whereIn('status', ['awaiting_payment', 'waiting'])
            ->with([
                'patient:id,facility_id,branch_id,patient_number,name,phone',
                'visit:id,facility_id,branch_id,patient_id,payer_id,status,emergency,started_at',
                'visit.payer:id,name,type',
                'room:id,facility_id,name,type',
                'fromRoom:id,facility_id,name',
                'destinationRoom:id,facility_id,name',
                'visit.charges:id,facility_id,visit_id,service_id,payer_id,currency,quantity,unit_price,total_amount,status',
                'visit.charges.service:id,name',
            ])
            ->orderByDesc('emergency')
            ->orderBy('arrived_at')
            ->orderBy('id')
            ->paginate(50)
            ->withQueryString()
            ->through(fn (QueueEntry $entry): array => [
                'id' => $entry->id,
                'status' => $entry->status,
                'room' => $entry->room?->name,
                'triage_room_id' => $entry->room?->type === 'triage' ? $entry->room_id : null,
                'destination_room' => $entry->destinationRoom?->name,
                'emergency' => $entry->emergency,
                'queued_at' => $entry->queued_at->toIso8601String(),
                'from_room' => $entry->fromRoom?->name,
                'waiting_minutes' => $entry->arrived_at === null
                    ? null
                    : max(0, (int) $entry->arrived_at->diffInMinutes(now())),
                'patient' => [
                    'id' => $entry->patient->id,
                    'patient_number' => $entry->patient->patient_number,
                    'name' => $entry->patient->name,
                    'phone' => $entry->patient->phone,
                ],
                'visit' => [
                    'id' => $entry->visit->id,
                    'payer' => $entry->visit->payer?->name,
                    'charges' => $entry->visit->charges->map(fn ($charge): array => [
                        'id' => $charge->id,
                        'service' => $charge->service->name,
                        'currency' => $charge->currency,
                        'total_amount' => $charge->total_amount,
                        'status' => $charge->status,
                    ]),
                ],
            ]);

        return Inertia::render('queue/index', [
            'queueEntries' => $queueEntries,
            'canViewTriage' => $request->user()->can('triage.view'),
            'canAssignRooms' => $request->user()->can('queue.send'),
            'triageRooms' => Room::query()
                ->where('facility_id', $facilityId)
                ->where('branch_id', $branchId)
                ->where('type', 'triage')
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
            'consultationServices' => Service::query()
                ->where('facility_id', $facilityId)
                ->where('is_active', true)
                ->where('category', 'consultation')
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }

    public function assign(AssignTriageRoomRequest $request, Visit $visit, AssignTriageRoom $action): RedirectResponse
    {
        $action->handle(
            $request->user(),
            $visit,
            (string) $request->session()->get('branch_id'),
            $request->validated('room_id'),
            $request,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Patient sent to the triage room.']);

        return to_route('queue.index');
    }
}
