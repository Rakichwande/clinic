<?php

namespace App\Http\Controllers;

use App\Actions\Queue\MoveToRoom;
use App\Actions\Triage\RecordVitals;
use App\Http\Requests\MoveToRoomRequest;
use App\Http\Requests\StoreVitalsRequest;
use App\Models\QueueEntry;
use App\Models\Room;
use App\Models\Visit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TriageController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('triage.view');

        $branchId = $request->session()->get('branch_id');

        abort_unless(is_string($branchId), 403);

        $facilityId = $request->user()->facility_id;
        $roomId = $request->session()->get('room_id');
        $triageRoom = is_string($roomId)
            ? Room::query()
                ->where('facility_id', $facilityId)
                ->where('branch_id', $branchId)
                ->where('type', 'triage')
                ->where('is_active', true)
                ->whereKey($roomId)
                ->first()
            : null;

        $queueQuery = QueueEntry::query()
            ->where('facility_id', $facilityId)
            ->where('branch_id', $branchId)
            ->whereIn('status', ['waiting', 'triaged']);

        if ($triageRoom === null) {
            $queueQuery->whereRaw('1 = 0');
        } else {
            $queueQuery->where('room_id', $triageRoom->id);
        }

        $queueEntries = $queueQuery
            ->with([
                'patient:id,facility_id,branch_id,patient_number,name,date_of_birth,age_years,age_estimated',
                'visit:id,facility_id,branch_id,patient_id,emergency',
                'fromRoom:id,facility_id,name',
            ])
            ->orderByDesc('emergency')
            ->orderBy('arrived_at')
            ->orderBy('id')
            ->paginate(50)
            ->withQueryString()
            ->through(fn (QueueEntry $entry): array => [
                'id' => $entry->id,
                'emergency' => $entry->emergency,
                'status' => $entry->status,
                'queued_at' => $entry->queued_at->toIso8601String(),
                'from_room' => $entry->fromRoom?->name,
                'minutes_since_arrived' => $entry->arrived_at === null
                    ? null
                    : max(0, (int) $entry->arrived_at->diffInMinutes(now())),
                'patient' => [
                    'name' => $entry->patient->name,
                    'patient_number' => $entry->patient->patient_number,
                    'age_years' => $entry->patient->date_of_birth?->age ?? $entry->patient->age_years,
                    'age_estimated' => $entry->patient->age_estimated,
                ],
                'visit' => [
                    'id' => $entry->visit->id,
                ],
            ]);

        $consultationRooms = Room::query()
            ->where('facility_id', $facilityId)
            ->where('branch_id', $branchId)
            ->where('type', 'consultation')
            ->where('is_active', true)
            ->orderBy('name')
            ->orderBy('id')
            ->get(['id', 'name', 'type'])
            ->map(fn (Room $room): array => [
                'id' => $room->id,
                'name' => $room->name,
                'type' => $room->type,
            ]);

        return Inertia::render('triage/index', [
            'queueEntries' => $queueEntries,
            'isSignedInToTriageRoom' => $triageRoom !== null,
            'consultationRooms' => $consultationRooms,
            'canRecordVitals' => $request->user()->can('triage.record'),
            'canViewConsultations' => $request->user()->can('consultations.view'),
        ]);
    }

    public function store(
        StoreVitalsRequest $request,
        Visit $visit,
        RecordVitals $action,
    ): RedirectResponse {
        $branchId = $request->session()->get('branch_id');

        abort_unless(is_string($branchId), 403);

        $vital = $action->handle(
            $request->user(),
            $visit,
            $branchId,
            $request->validated(),
            $request,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $vital->abnormal_flags === []
                ? 'Vitals recorded. Review against clinician-approved reference ranges.'
                : 'Vitals recorded. Review flagged measurements: '.implode(', ', $vital->abnormal_flags).'.',
        ]);

        return to_route('triage.index');
    }

    public function move(
        MoveToRoomRequest $request,
        Visit $visit,
        MoveToRoom $action,
    ): RedirectResponse {
        $branchId = $request->session()->get('branch_id');

        abort_unless(is_string($branchId), 403);

        $action->handle(
            $request->user(),
            $visit,
            $branchId,
            $request->validated()['room_id'],
            $request,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Patient sent to the consultation room.',
        ]);

        return to_route('triage.index');
    }
}
