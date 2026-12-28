<?php

namespace App\Http\Controllers;

use App\Actions\Queue\MoveToRoom;
use App\Actions\Queue\StationRooms;
use App\Actions\Triage\RecordProcedure;
use App\Actions\Triage\RecordVitals;
use App\Http\Requests\MoveToRoomRequest;
use App\Http\Requests\StoreTriageProcedureRequest;
use App\Http\Requests\StoreVitalsRequest;
use App\Models\Patient;
use App\Models\QueueEntry;
use App\Models\Room;
use App\Models\Service;
use App\Models\TriageProcedure;
use App\Models\Visit;
use App\Models\Vital;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TriageController extends Controller
{
    public function index(Request $request, StationRooms $stations): Response
    {
        $this->authorize('triage.view');

        $branchId = $request->session()->get('branch_id');

        abort_unless(is_string($branchId), 403);

        $facilityId = $request->user()->facility_id;
        $atTriage = QueueEntry::query()
            ->where('facility_id', $facilityId)
            ->where('branch_id', $branchId)
            ->whereIn('status', ['waiting', 'triaged']);
        $counts = (clone $atTriage)
            ->whereIn('room_id', $stations->ids($request, 'triage'))
            ->selectRaw('room_id, count(*) as total')
            ->groupBy('room_id')
            ->pluck('total', 'room_id');
        $rooms = Room::query()
            ->whereIn('id', $stations->ids($request, 'triage'))
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Room $room): array => [
                'id' => $room->id,
                'name' => $room->name,
                'patients' => (int) ($counts[$room->id] ?? 0),
            ]);
        // An unknown or switched-off room falls back to showing all of them.
        $selectedRoomId = $rooms->firstWhere('id', $request->query('room'))['id'] ?? null;

        $queueEntries = (clone $atTriage)
            ->whereIn('room_id', $selectedRoomId === null ? $stations->ids($request, 'triage') : [$selectedRoomId])
            ->with([
                'patient:id,facility_id,branch_id,patient_number,name,surname,other_names,date_of_birth,age_years,age_estimated,sex,address,town,occupation',
                'visit:id,facility_id,branch_id,patient_id,payer_id,emergency',
                'visit.payer:id,facility_id,name',
                'visit.latestVital:id,facility_id,visit_id,recorded_at,temperature_c,pulse_rate,respiratory_rate,systolic_bp,diastolic_bp,oxygen_saturation,weight_kg,height_cm,pain_score,notes,abnormal_flags',
                'room:id,facility_id,name',
                'fromRoom:id,facility_id,name',
            ])
            ->orderByDesc('emergency')
            ->orderBy('queued_at')
            ->orderBy('id')
            ->paginate(50)
            ->withQueryString()
            ->through(fn (QueueEntry $entry): array => [
                'id' => $entry->id,
                'emergency' => $entry->emergency,
                'status' => $entry->status,
                'room' => $entry->room?->name,
                'queued_at' => $entry->queued_at->toIso8601String(),
                'from_room' => $entry->fromRoom?->name,
                'minutes_since_arrived' => $entry->arrived_at === null
                    ? null
                    : max(0, (int) $entry->arrived_at->diffInMinutes(now())),
                'patient' => [
                    'name' => $entry->patient->name,
                    'surname' => $entry->patient->surname,
                    'other_names' => $entry->patient->other_names,
                    'patient_number' => $entry->patient->patient_number,
                    'age_years' => $entry->patient->date_of_birth?->age ?? $entry->patient->age_years,
                    'age_estimated' => $entry->patient->age_estimated,
                    'sex' => $entry->patient->sex,
                    'residence' => $this->residence($entry->patient),
                    'occupation' => $entry->patient->occupation,
                ],
                'visit' => [
                    'id' => $entry->visit->id,
                    'payer' => $entry->visit->payer?->name,
                    'note' => null,
                    'procedures' => TriageProcedure::query()
                        ->where('visit_id', $entry->visit_id)
                        ->with('service:id,facility_id,name')
                        ->orderBy('performed_at')
                        ->get()
                        ->map(fn (TriageProcedure $procedure): array => [
                            'id' => $procedure->id,
                            'name' => $procedure->service->name,
                            'quantity' => $procedure->quantity,
                            'notes' => $procedure->notes,
                        ]),
                ],
                'latest_vitals' => $this->formatLatestVital($entry->visit->latestVital),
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
            'triageRooms' => $rooms,
            'selectedRoomId' => $selectedRoomId,
            'canManageRooms' => $request->user()->hasPermissionTo('setup.manage'),
            'consultationRooms' => $consultationRooms,
            'procedureServices' => Service::query()
                ->where('facility_id', $facilityId)
                ->where('category', 'procedure')
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
            'canRecordVitals' => $request->user()->can('triage.record'),
            'canViewConsultations' => $request->user()->can('consultations.view'),
        ]);
    }

    private function residence(Patient $patient): ?string
    {
        $parts = array_filter(
            [$patient->address, $patient->town],
            fn (?string $value): bool => $value !== null && trim($value) !== '',
        );

        return $parts === [] ? null : implode(', ', $parts);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function formatLatestVital(?Vital $vital): ?array
    {
        if ($vital === null) {
            return null;
        }

        $heightCm = $vital->height_cm;
        $weightKg = $vital->weight_kg;
        $bmi = null;

        if (
            is_numeric($heightCm)
            && is_numeric($weightKg)
            && (float) $heightCm > 0
            && (float) $weightKg > 0
        ) {
            $bmi = round((float) $weightKg / (((float) $heightCm / 100) ** 2), 1);
        }

        return [
            'recorded_at' => $vital->recorded_at->toIso8601String(),
            'temperature_c' => $vital->temperature_c,
            'pulse_rate' => $vital->pulse_rate,
            'respiratory_rate' => $vital->respiratory_rate,
            'systolic_bp' => $vital->systolic_bp,
            'diastolic_bp' => $vital->diastolic_bp,
            'oxygen_saturation' => $vital->oxygen_saturation,
            'weight_kg' => $weightKg,
            'height_cm' => $heightCm,
            'bmi' => $bmi,
            'pain_score' => $vital->pain_score,
            'abnormal_flags' => $vital->abnormal_flags ?? [],
            'notes' => $vital->notes,
        ];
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

        return back(fallback: route('triage.index'));
    }

    public function storeProcedure(
        StoreTriageProcedureRequest $request,
        Visit $visit,
        RecordProcedure $action,
    ): RedirectResponse {
        $branchId = $request->session()->get('branch_id');

        abort_unless(is_string($branchId), 403);

        $action->handle($request->user(), $visit, $branchId, [
            'service_id' => $request->string('service_id')->toString(),
            'quantity' => $request->integer('quantity'),
            'notes' => $request->filled('notes') ? $request->string('notes')->toString() : null,
        ], $request);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Procedure recorded and added to the bill.']);

        return back(fallback: route('triage.index'));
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

        return back(fallback: route('triage.index'));
    }
}
