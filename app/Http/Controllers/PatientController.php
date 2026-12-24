<?php

namespace App\Http\Controllers;

use App\Actions\Patients\RegisterPatient;
use App\Http\Requests\StorePatientRequest;
use App\Models\Patient;
use App\Models\Payer;
use App\Models\QueueEntry;
use App\Models\Room;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PatientController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('patients.view');

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $facilityId = $request->user()->facility_id;
        $search = trim($validated['search'] ?? '');
        $patients = collect();

        if ($search !== '') {
            $escapedSearch = addcslashes($search, '%_\\');

            $patients = Patient::query()
                ->where('facility_id', $facilityId)
                ->where(function ($query) use ($escapedSearch): void {
                    $query->where('name', 'like', "%{$escapedSearch}%")
                        ->orWhere('patient_number', 'like', "%{$escapedSearch}%")
                        ->orWhere('national_id', 'like', "%{$escapedSearch}%")
                        ->orWhere('phone', 'like', "%{$escapedSearch}%");
                })
                ->orderBy('name')
                ->orderBy('id')
                ->limit(30)
                ->get([
                    'id',
                    'facility_id',
                    'branch_id',
                    'patient_number',
                    'name',
                    'sex',
                    'national_id',
                    'date_of_birth',
                    'age_years',
                    'age_estimated',
                    'phone',
                ]);

            $queued = QueueEntry::query()
                ->where('facility_id', $facilityId)
                ->whereIn('patient_id', $patients->pluck('id'))
                ->whereIn('status', ['awaiting_payment', 'waiting', 'triaged'])
                ->pluck('patient_id')
                ->flip();

            $patients->each(fn (Patient $patient) => $patient->setAttribute('in_queue', $queued->has($patient->id)));
        }

        return Inertia::render('patients/index', [
            'patients' => $patients,
            'search' => $search,
            'payers' => Payer::query()
                ->where('facility_id', $facilityId)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'type']),
            'cashPayerId' => Payer::query()
                ->where('facility_id', $facilityId)
                ->where('is_active', true)
                ->where('type', 'cash')
                ->orderBy('name')
                ->value('id'),
            'triageRooms' => Room::query()
                ->where('facility_id', $facilityId)
                ->where('branch_id', $request->session()->get('branch_id'))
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

    public function store(StorePatientRequest $request, RegisterPatient $action): RedirectResponse
    {
        $data = $request->validated();

        $branchId = $request->session()->get('branch_id');

        abort_unless(is_string($branchId), 403);

        $registration = $action->handle($request->user(), $branchId, $data, $request);
        $patient = $registration['patient'];
        $possibleDuplicate = $registration['possibleDuplicate'];

        Inertia::flash('toast', [
            'type' => $possibleDuplicate ? 'warning' : 'success',
            'message' => $possibleDuplicate
                ? 'A possible duplicate was found. Review the matching records before continuing.'
                : 'Patient registered.',
        ]);

        return to_route('patients.index', [
            'search' => $possibleDuplicate ? $patient->name : $patient->patient_number,
        ]);
    }
}
