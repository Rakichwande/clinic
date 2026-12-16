<?php

namespace App\Http\Controllers;

use App\Actions\Triage\RecordVitals;
use App\Http\Requests\StoreVitalsRequest;
use App\Models\QueueEntry;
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
        $queueEntries = QueueEntry::query()
            ->where('facility_id', $facilityId)
            ->where('branch_id', $branchId)
            ->where('status', 'waiting')
            ->with([
                'patient:id,facility_id,branch_id,patient_number,name,date_of_birth,age_years,age_estimated',
                'visit:id,facility_id,branch_id,patient_id,emergency',
            ])
            ->orderByDesc('emergency')
            ->orderBy('queued_at')
            ->orderBy('id')
            ->paginate(50)
            ->withQueryString()
            ->through(fn (QueueEntry $entry): array => [
                'id' => $entry->id,
                'emergency' => $entry->emergency,
                'queued_at' => $entry->queued_at->toIso8601String(),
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

        return Inertia::render('triage/index', [
            'queueEntries' => $queueEntries,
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
}
