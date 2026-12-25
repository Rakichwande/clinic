<?php

namespace App\Http\Controllers;

use App\Models\ClinicalEntry;
use App\Models\Consultation;
use App\Models\LabResult;
use App\Models\Prescription;
use App\Models\User;
use App\Models\Visit;
use App\Models\Vital;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VisitSummaryController extends Controller
{
    public function show(Request $request, Visit $visit): Response
    {
        $this->authorize('consultations.view', $visit);

        abort_unless($visit->branch_id === $request->session()->get('branch_id'), 404);

        $visit->load(['patient', 'branch', 'payer', 'facility']);
        $patient = $visit->patient;
        $facilityId = $visit->facility_id;

        $vitals = Vital::query()
            ->where('facility_id', $facilityId)
            ->where('visit_id', $visit->id)
            ->orderBy('recorded_at')
            ->get();
        $staff = User::query()
            ->where('facility_id', $facilityId)
            ->whereIn('id', $vitals->pluck('recorded_by')->filter())
            ->pluck('name', 'id');

        return Inertia::render('consultations/summary', [
            'facility' => ['name' => $visit->facility->name, 'branch' => $visit->branch->name],
            'visit' => [
                'id' => $visit->id,
                'started_at' => $visit->started_at->toIso8601String(),
                'payer' => $visit->payer?->name,
            ],
            'patient' => [
                'name' => $patient->name,
                'patient_number' => $patient->patient_number,
                'sex' => $patient->sex,
                'age_years' => $patient->date_of_birth?->age ?? $patient->age_years,
                'phone' => $patient->phone,
                'town' => $patient->town,
            ],
            'vitals' => $vitals->map(fn (Vital $vital): array => [
                ...$vital->only([
                    'temperature_c', 'pulse_rate', 'respiratory_rate', 'systolic_bp',
                    'diastolic_bp', 'oxygen_saturation', 'weight_kg', 'height_cm', 'pain_score', 'notes',
                ]),
                'recorded_at' => $vital->recorded_at->toIso8601String(),
                'recorded_by' => $staff[$vital->recorded_by] ?? null,
            ]),
            'entries' => ClinicalEntry::query()
                ->forVisit($visit)
                ->get(['id', 'category', 'body']),
            'consultations' => Consultation::query()
                ->where('facility_id', $facilityId)
                ->where('visit_id', $visit->id)
                ->with(['diagnoses', 'clinician:id,name'])
                ->orderBy('recorded_at')
                ->get()
                ->map(fn (Consultation $consultation): array => [
                    ...$consultation->only(['examination', 'assessment', 'plan']),
                    'clinician' => $consultation->clinician?->name,
                    'diagnoses' => $consultation->diagnoses->map->only(['diagnosis', 'icd_code', 'type']),
                ]),
            'results' => LabResult::query()
                ->where('facility_id', $facilityId)
                ->whereNotNull('approved_at')
                ->whereHas('order', fn ($query) => $query->where('visit_id', $visit->id))
                ->with('testComponent:id,name,unit')
                ->get()
                ->map(fn (LabResult $result): array => [
                    'id' => $result->id,
                    'name' => $result->testComponent->name,
                    'value' => $result->result_value,
                    'unit' => $result->testComponent->unit,
                ]),
            'prescriptions' => Prescription::query()
                ->where('status', '!=', 'cancelled')
                ->where('facility_id', $facilityId)
                ->where('visit_id', $visit->id)
                ->with('product:id,name')
                ->get()
                ->map(fn (Prescription $prescription): array => [
                    'id' => $prescription->id,
                    'medicine' => $prescription->product?->name ?? $prescription->external_name,
                    ...$prescription->only(['dose', 'route', 'frequency', 'duration']),
                ]),
        ]);
    }
}
