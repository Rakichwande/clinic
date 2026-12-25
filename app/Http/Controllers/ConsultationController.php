<?php

namespace App\Http\Controllers;

use App\Actions\Consultations\RecordConsultation;
use App\Actions\Pharmacy\StockAvailability;
use App\Actions\Visits\CreateChargeForVisit;
use App\Http\Requests\StoreConsultationRequest;
use App\Models\ClinicalEntry;
use App\Models\Consultation;
use App\Models\Diagnosis;
use App\Models\Order;
use App\Models\Prescription;
use App\Models\Product;
use App\Models\QueueEntry;
use App\Models\Room;
use App\Models\Service;
use App\Models\User;
use App\Models\Visit;
use App\Models\Vital;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ConsultationController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('consultations.view');

        $branchId = $request->session()->get('branch_id');

        abort_unless(is_string($branchId), 403);

        $facilityId = $request->user()->facility_id;
        $roomId = $request->session()->get('room_id');
        $consultationRoom = is_string($roomId)
            ? Room::query()
                ->where('facility_id', $facilityId)
                ->where('branch_id', $branchId)
                ->where('type', 'consultation')
                ->where('is_active', true)
                ->whereKey($roomId)
                ->first()
            : null;

        $queueEntries = QueueEntry::query()
            ->where('facility_id', $facilityId)
            ->where('branch_id', $branchId)
            ->awaitingDoctor()
            ->when(
                $consultationRoom !== null,
                fn (Builder $query): Builder => $query->where('room_id', $consultationRoom->id),
                fn (Builder $query): Builder => $query->whereRaw('1 = 0'),
            )
            ->with([
                'patient:id,facility_id,branch_id,patient_number,name,age_years,date_of_birth,age_estimated',
                'visit:id,facility_id,branch_id,patient_id,emergency,started_at',
                'fromRoom:id,facility_id,type',
            ])
            ->orderByDesc('emergency')
            ->orderBy('queued_at')
            ->orderBy('id')
            ->paginate(50)
            ->withQueryString()
            ->through(fn (QueueEntry $entry): array => [
                'id' => $entry->id,
                'emergency' => $entry->emergency,
                'from_lab' => in_array($entry->fromRoom?->type, ['laboratory', 'billing'], true),
                'patient' => [
                    'id' => $entry->patient->id,
                    'name' => $entry->patient->name,
                    'patient_number' => $entry->patient->patient_number,
                    'age_years' => $entry->patient->date_of_birth?->age ?? $entry->patient->age_years,
                    'age_estimated' => $entry->patient->age_estimated,
                ],
                'visit' => [
                    'id' => $entry->visit->id,
                    'started_at' => $entry->visit->started_at->toIso8601String(),
                ],
            ]);

        return Inertia::render('consultations/index', [
            'queueEntries' => $queueEntries,
            // Finished but not closed: kept reachable so tests, medicines or diagnoses can still be added.
            'openVisits' => $consultationRoom === null ? [] : QueueEntry::query()
                ->where('branch_id', $branchId)
                ->where('room_id', $consultationRoom->id)
                ->where('status', 'consulted')
                ->whereNotIn('id', QueueEntry::query()->awaitingDoctor()->select('id'))
                ->with('patient:id,facility_id,branch_id,patient_number,name')
                ->orderBy('queued_at')
                ->get()
                ->map(fn (QueueEntry $entry): array => [
                    'visit_id' => $entry->visit_id,
                    'name' => $entry->patient->name,
                    'patient_number' => $entry->patient->patient_number,
                ]),
            'isSignedInToConsultationRoom' => $consultationRoom !== null,
            'canRecordConsultation' => $request->user()->can('consultations.record'),
        ]);
    }

    public function show(Request $request, Visit $visit, CreateChargeForVisit $createCharge, StockAvailability $stock): Response
    {
        $this->authorize('consultations.view', $visit);

        $branchId = $request->session()->get('branch_id');

        abort_unless(is_string($branchId), 403);

        $roomId = $request->session()->get('room_id');
        $consultationRoom = is_string($roomId)
            ? Room::query()
                ->where('facility_id', $request->user()->facility_id)
                ->where('branch_id', $branchId)
                ->where('type', 'consultation')
                ->where('is_active', true)
                ->whereKey($roomId)
                ->first()
            : null;

        abort_if($consultationRoom === null, 403, 'Sign in to a consultation room to view this patient.');

        $queueEntry = QueueEntry::query()
            ->where('facility_id', $request->user()->facility_id)
            ->where('branch_id', $branchId)
            ->where('visit_id', $visit->id)
            ->where('room_id', $consultationRoom->id)
            ->whereIn('status', ['triaged', 'consulted'])
            ->firstOrFail();

        $visit->load('patient:id,facility_id,branch_id,patient_number,name,sex,date_of_birth,age_years,age_estimated');

        $currentVitals = Vital::query()
            ->where('facility_id', $request->user()->facility_id)
            ->where('branch_id', $branchId)
            ->where('visit_id', $visit->id)
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Vital $vital): array => $this->formatVitals($vital));

        $currentConsultation = Consultation::query()
            ->where('facility_id', $request->user()->facility_id)
            ->where('branch_id', $branchId)
            ->where('visit_id', $visit->id)
            ->with('diagnoses')
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->first();

        $laboratoryResults = Order::query()
            ->where('facility_id', $request->user()->facility_id)
            ->where('branch_id', $branchId)
            ->where('visit_id', $visit->id)
            ->where('status', 'completed')
            ->whereHas('labResults', fn (Builder $query): Builder => $query->whereNotNull('approved_at'))
            ->with([
                'service:id,facility_id,name',
                'labResults' => fn (HasMany $query): HasMany => $query
                    ->whereNotNull('approved_at')
                    ->with([
                        'testComponent:id,facility_id,service_id,name,unit,reference_range,lower_limit,upper_limit',
                        'approvedBy:id,name',
                    ])
                    ->orderBy('approved_at')
                    ->orderBy('id'),
            ])
            ->orderBy('ordered_at')
            ->orderBy('id')
            ->get()
            ->flatMap(fn (Order $order): array => $order->labResults
                ->map(fn ($result): array => [
                    'id' => $result->id,
                    'test_name' => $order->service->name,
                    'component_name' => $result->testComponent->name,
                    'value' => $result->result_value,
                    'unit' => $result->testComponent->unit,
                    'reference_range' => $result->testComponent->reference_range,
                    'interpretation' => $result->interpretation,
                    'is_anomalous' => $result->is_anomalous,
                    'notes' => $result->notes,
                    'approved_by' => $result->approvedBy->name,
                    'approved_at' => $result->approved_at->toIso8601String(),
                ])
                ->all())
            ->values();

        $canPrescribe = $queueEntry->status === 'consulted'
            && $request->user()->can('prescriptions.create', $visit);
        $availableProducts = [];

        if ($canPrescribe) {
            $today = today()->toDateString();
            $eligibleBatches = static fn (Builder $query): Builder => $query
                ->whereDate('expiry_date', '>=', $today)
                ->where('quantity_on_hand', '>', 0);

            $availableProducts = Product::query()
                ->where('facility_id', $request->user()->facility_id)
                ->where('is_active', true)
                ->orderBy('name')
                ->orderBy('id')
                ->withMin(['batches as next_expiry' => $eligibleBatches], 'expiry_date')
                ->get(['id', 'service_id', 'name', 'generic_name', 'dosage_form', 'strength', 'unit'])
                ->map(fn (Product $product): array => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'generic_name' => $product->generic_name,
                    'dosage_form' => $product->dosage_form,
                    'strength' => $product->strength,
                    'unit' => $product->unit,
                    'available_quantity' => (string) $stock->free($request->user()->facility_id, $product->id),
                    'next_expiry' => substr((string) $product->next_expiry, 0, 10),
                    'price' => $product->service_id === null ? null : $createCharge
                        ->currentPrice($request->user()->facility_id, $visit, $product->service_id)
                        ?->only(['currency', 'amount']),
                ]);
        }

        $prescriptions = Prescription::query()
            ->where('facility_id', $request->user()->facility_id)
            ->where('branch_id', $branchId)
            ->where('visit_id', $visit->id)
            ->with('product:id,facility_id,name,strength,dosage_form')
            ->orderByDesc('prescribed_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Prescription $prescription): array => [
                'id' => $prescription->id,
                'medicine_name' => $prescription->product?->name ?? $prescription->external_name,
                'strength' => $prescription->product?->strength,
                'dosage_form' => $prescription->product?->dosage_form,
                'external' => $prescription->product_id === null,
                'status' => $prescription->status,
                'dose' => $prescription->dose,
                'route' => $prescription->route,
                'frequency' => $prescription->frequency,
                'duration' => $prescription->duration,
                'quantity' => $prescription->quantity,
                'instructions' => $prescription->instructions,
                'prescribed_at' => $prescription->prescribed_at->toIso8601String(),
            ]);

        $visitHistory = Visit::query()
            ->where('facility_id', $request->user()->facility_id)
            ->where('patient_id', $visit->patient_id)
            ->where('id', '!=', $visit->id)
            ->with(['consultations', 'diagnoses', 'vitals'])
            ->orderByDesc('started_at')
            ->orderByDesc('id')
            ->limit(10)
            ->get()
            ->map(fn (Visit $historyVisit): array => [
                'id' => $historyVisit->id,
                'started_at' => $historyVisit->started_at->toIso8601String(),
                'status' => $historyVisit->status,
                'consultations' => $historyVisit->consultations
                    ->sortBy('recorded_at')
                    ->values()
                    ->map(fn (Consultation $consultation): array => [
                        'chief_complaint' => $consultation->chief_complaint,
                        'history' => $consultation->history,
                        'examination' => $consultation->examination,
                        'assessment' => $consultation->assessment,
                        'plan' => $consultation->plan,
                        'recorded_at' => $consultation->recorded_at->toIso8601String(),
                    ]),
                'diagnoses' => $historyVisit->diagnoses
                    ->sortBy('recorded_at')
                    ->values()
                    ->map(fn (Diagnosis $diagnosis): array => [
                        'diagnosis' => $diagnosis->diagnosis,
                        'icd_code' => $diagnosis->icd_code,
                        'type' => $diagnosis->type,
                    ]),
                'vitals' => $historyVisit->vitals
                    ->sortBy('recorded_at')
                    ->values()
                    ->map(fn (Vital $vital): array => $this->formatVitals($vital)),
            ]);

        return Inertia::render('consultations/show', [
            'visit' => [
                'id' => $visit->id,
                'started_at' => $visit->started_at->toIso8601String(),
                'emergency' => $visit->emergency,
                'patient' => [
                    'id' => $visit->patient->id,
                    'name' => $visit->patient->name,
                    'patient_number' => $visit->patient->patient_number,
                    'sex' => $visit->patient->sex,
                    'age_years' => $visit->patient->date_of_birth?->age ?? $visit->patient->age_years,
                    'age_estimated' => $visit->patient->age_estimated,
                ],
            ],
            'currentVitals' => $currentVitals,
            'clinicalEntries' => ClinicalEntry::query()
                ->forVisit($visit)
                ->get(['id', 'category', 'body']),
            'canEditClinicalEntries' => $visit->status === 'open'
                && $request->user()->can('consultations.record', $visit),
            'laboratoryResults' => $laboratoryResults,
            'currentConsultation' => $currentConsultation === null ? null : [
                'chief_complaint' => $currentConsultation->chief_complaint,
                'history' => $currentConsultation->history,
                'examination' => $currentConsultation->examination,
                'assessment' => $currentConsultation->assessment,
                'plan' => $currentConsultation->plan,
                'recorded_at' => $currentConsultation->recorded_at->toIso8601String(),
                'diagnoses' => $currentConsultation->diagnoses
                    ->sortBy('recorded_at')
                    ->values()
                    ->map(fn (Diagnosis $diagnosis): array => [
                        'diagnosis' => $diagnosis->diagnosis,
                        'icd_code' => $diagnosis->icd_code,
                        'type' => $diagnosis->type,
                    ]),
            ],
            'visitHistory' => $visitHistory,
            'canRecordConsultation' => $queueEntry->status === 'triaged'
                && $request->user()->can('consultations.record', $visit),
            'canOrderTests' => $queueEntry->status === 'consulted'
                && $request->user()->can('orders.create', $visit),
            'diagnosisHistory' => Diagnosis::query()
                ->where('visit_id', $visit->id)
                ->orderBy('recorded_at')
                ->get()
                ->map(fn (Diagnosis $diagnosis): array => [
                    'id' => $diagnosis->id,
                    'diagnosis' => $diagnosis->diagnosis,
                    'icd_code' => $diagnosis->icd_code,
                    'type' => $diagnosis->type,
                    'by' => User::query()->whereKey($diagnosis->recorded_by)->value('name'),
                    'at' => $diagnosis->recorded_at->toIso8601String(),
                ]),
            'canAddDiagnosis' => $queueEntry->status === 'consulted'
                && $request->user()->can('consultations.record', $visit),
            'canOrderAndSend' => $queueEntry->return_room_id === null
                && $request->user()->can('orders.create', $visit),
            'laboratoryServices' => $request->user()->can('orders.create', $visit)
                ? Service::query()
                    ->where('facility_id', $request->user()->facility_id)
                    ->where('category', 'laboratory')
                    ->where('is_active', true)
                    ->orderBy('name')
                    ->orderBy('id')
                    ->get(['id', 'name'])
                    ->map(fn (Service $service): array => [
                        'id' => $service->id,
                        'name' => $service->name,
                    ])
                : [],
            'handover' => [
                'canSend' => $queueEntry->status === 'consulted'
                    && $queueEntry->return_room_id === null
                    && $request->user()->can('consultations.record', $visit),
                'note' => $queueEntry->handover_note,
            ],
            'canSendToLab' => $visit->status === 'open'
                && $request->user()->can('orders.create', $visit),
            'canPrescribe' => $canPrescribe,
            'availableProducts' => $availableProducts,
            'prescriptions' => $prescriptions,
        ]);
    }

    public function store(
        StoreConsultationRequest $request,
        Visit $visit,
        RecordConsultation $action,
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
            'message' => 'Consultation recorded.',
        ]);

        return to_route('visits.consultations.show', $visit);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatVitals(Vital $vital): array
    {
        return [
            'recorded_at' => $vital->recorded_at->toIso8601String(),
            'age_years' => $vital->age_years,
            'temperature_c' => $vital->temperature_c,
            'pulse_rate' => $vital->pulse_rate,
            'respiratory_rate' => $vital->respiratory_rate,
            'systolic_bp' => $vital->systolic_bp,
            'diastolic_bp' => $vital->diastolic_bp,
            'oxygen_saturation' => $vital->oxygen_saturation,
            'weight_kg' => $vital->weight_kg,
            'height_cm' => $vital->height_cm,
            'pain_score' => $vital->pain_score,
            'abnormal_flags' => $vital->abnormal_flags ?? [],
            'notes' => $vital->notes,
        ];
    }
}
