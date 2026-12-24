<?php

namespace App\Http\Controllers;

use App\Actions\Prescriptions\CancelPrescription;
use App\Actions\Prescriptions\Prescribe;
use App\Http\Requests\StorePrescriptionRequest;
use App\Models\Prescription;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PrescriptionController extends Controller
{
    public function store(
        StorePrescriptionRequest $request,
        Visit $visit,
        Prescribe $action,
    ): RedirectResponse {
        $branchId = $request->session()->get('branch_id');

        abort_unless(is_string($branchId), 403);

        $action->handle(
            $request->user(),
            $visit,
            $branchId,
            $request->validated(),
            $request,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Prescription recorded.',
        ]);

        return to_route('visits.consultations.show', $visit);
    }

    public function destroy(Request $request, Visit $visit, string $prescription, CancelPrescription $action): RedirectResponse
    {
        $this->authorize('prescriptions.create', $visit);
        $action->handle($request->user(), Prescription::query()
            ->where('facility_id', $request->user()->facility_id)
            ->where('branch_id', $request->session()->get('branch_id'))
            ->where('visit_id', $visit->id)
            ->whereKey($prescription)
            ->firstOrFail(), $request);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Prescription cancelled.']);

        return to_route('visits.consultations.show', $visit);
    }

    public function print(Request $request, Visit $visit, string $prescription): Response
    {
        // The cashier and pharmacist hand this report to the patient too.
        abort_unless($visit->facility_id === $request->user()->facility_id && ($request->user()->can('prescriptions.create', $visit)
            || $request->user()->hasPermissionTo('billing.view')
            || $request->user()->hasPermissionTo('pharmacy.view')), 403);

        $branchId = $request->session()->get('branch_id');

        abort_unless(is_string($branchId), 403);

        $prescription = Prescription::query()
            ->where('facility_id', $request->user()->facility_id)
            ->where('branch_id', $branchId)
            ->where('visit_id', $visit->id)
            ->whereNull('product_id')
            ->where('status', '!=', 'cancelled')
            ->whereKey($prescription)
            ->with('patient:id,facility_id,branch_id,patient_number,name')
            ->firstOrFail();

        $prescriber = User::query()
            ->where('facility_id', $request->user()->facility_id)
            ->whereKey($prescription->prescriber_id)
            ->firstOrFail();

        return Inertia::render('prescriptions/print', [
            'facilityName' => $request->user()->facility->name,
            'patient' => [
                'name' => $prescription->patient->name,
                'patient_number' => $prescription->patient->patient_number,
            ],
            'prescriberName' => $prescriber->name,
            'prescription' => [
                'medicine_name' => $prescription->external_name,
                'dose' => $prescription->dose,
                'route' => $prescription->route,
                'frequency' => $prescription->frequency,
                'duration' => $prescription->duration,
                'quantity' => $prescription->quantity,
                'instructions' => $prescription->instructions,
                'prescribed_at' => $prescription->prescribed_at->toIso8601String(),
            ],
        ]);
    }
}
