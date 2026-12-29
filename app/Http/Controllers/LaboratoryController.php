<?php

namespace App\Http\Controllers;

use App\Actions\Laboratory\AddLabTests;
use App\Actions\Laboratory\ApproveResults;
use App\Actions\Laboratory\CancelLabTest;
use App\Actions\Laboratory\CollectSample;
use App\Actions\Laboratory\EnterResult;
use App\Actions\Laboratory\ReturnToDoctor;
use App\Actions\Laboratory\RouteLabPatient;
use App\Actions\Laboratory\SubmitLabReport;
use App\Actions\Queue\StationRooms;
use App\Http\Requests\ApproveLabResultsRequest;
use App\Http\Requests\CollectSampleRequest;
use App\Http\Requests\StoreLabResultRequest;
use App\Http\Requests\StoreLabTestsRequest;
use App\Http\Requests\SubmitLabReportRequest;
use App\Models\Charge;
use App\Models\Order;
use App\Models\Price;
use App\Models\QueueEntry;
use App\Models\Service;
use App\Models\TestComponent;
use App\Models\Visit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LaboratoryController extends Controller
{
    public function index(Request $request, StationRooms $stations, RouteLabPatient $routeLabPatient): Response
    {
        $this->authorize('laboratory.view');

        $branchId = $request->session()->get('branch_id');

        abort_unless(is_string($branchId), 403);

        $facilityId = $request->user()->facility_id;
        $openLabOrder = fn (Builder $query): Builder => $query
            ->whereIn('status', ['ordered', 'sample_collected'])
            ->whereHas('service', fn (Builder $query): Builder => $query->where('category', 'laboratory'));

        // Patients in a lab room, plus tests ordered for someone not yet sent to any lab room.
        $entries = QueueEntry::query()
            ->where('facility_id', $facilityId)
            ->where('branch_id', $branchId)
            ->whereHas('visit', fn (Builder $query): Builder => $query->where('status', 'open'))
            ->where(fn (Builder $query) => $query
                ->whereIn('room_id', $stations->ids($request, 'laboratory'))
                ->orWhere(fn (Builder $query) => $query
                    ->whereDoesntHave('room', fn (Builder $query) => $query->where('type', 'laboratory'))
                    ->whereIn('visit_id', $openLabOrder(Order::query()
                        ->where('facility_id', $facilityId)
                        ->where('branch_id', $branchId))->select('visit_id'))))
            ->with([
                'patient:id,facility_id,patient_number,name,sex,date_of_birth,age_years',
                'visit.payer:id,facility_id,name,type',
                'room:id,facility_id,name,type',
            ])
            ->orderByDesc('emergency')
            ->orderBy('queued_at')
            ->orderBy('id')
            ->limit(100)
            ->get()
            ->reject(fn (QueueEntry $entry): bool => $this->heldForPayment($entry, $routeLabPatient))
            ->values();

        $rooms = $stations->tabs($request, 'laboratory', QueueEntry::query()->whereKey($entries->pluck('id')));
        $selectedRoomId = $stations->selected($request, $rooms);
        // Patients not yet sent to a lab room appear under All rooms only.
        $allCount = $entries->count();

        if ($selectedRoomId !== null) {
            $entries = $entries->where('room_id', $selectedRoomId)->values();
        }

        $selected = $entries->firstWhere('visit_id', $request->query('visit'))
            ?? $entries->first();

        return Inertia::render('laboratory/index', [
            'rooms' => $rooms,
            'selectedRoomId' => $selectedRoomId,
            'allCount' => $allCount,
            'canManageRooms' => $request->user()->hasPermissionTo('setup.manage'),
            'patients' => $entries->map(fn (QueueEntry $entry): array => [
                'visit_id' => $entry->visit_id,
                'name' => $entry->patient->name,
                'patient_number' => $entry->patient->patient_number,
                'emergency' => $entry->emergency,
                'not_sent' => $entry->room?->type !== 'laboratory',
            ])->values(),
            'current' => $selected === null ? null : $this->serializeVisit($selected),
            'canAddTests' => $request->user()->can('orders.create'),
            'canCollectSamples' => $request->user()->can('laboratory.collect'),
            'canEnterResults' => $request->user()->can('laboratory.results.enter'),
            'canApproveResults' => $request->user()->can('laboratory.results.approve'),
        ]);
    }

    /** A cash patient whose open tests are all unpaid is not lab work yet. */
    private function heldForPayment(QueueEntry $entry, RouteLabPatient $routeLabPatient): bool
    {
        if (! $routeLabPatient->owesForTests($entry->visit)) {
            return false;
        }

        $orders = Order::query()
            ->where('facility_id', $entry->facility_id)
            ->where('visit_id', $entry->visit_id);

        return ! (clone $orders)->where('status', 'sample_collected')->exists()
            && ! Charge::query()
                ->where('facility_id', $entry->facility_id)
                ->where('charge_source_type', 'test_order')
                ->where('status', 'paid')
                ->whereIn('charge_source_id', (clone $orders)->where('status', 'ordered')->select('id'))
                ->exists();
    }

    public function addTests(StoreLabTestsRequest $request, Visit $visit, AddLabTests $action): RedirectResponse
    {
        $destination = $action->handle(
            $request->user(),
            $visit,
            $this->branchId($request),
            $request->validated('service_ids'),
            $request,
        );

        return $this->backToLab($visit->id, $destination === 'billing'
            ? 'Tests billed. Patient queued to the cashier.'
            : 'Tests added and billed.');
    }

    public function cancelTest(Request $request, Order $order, CancelLabTest $action): RedirectResponse
    {
        $this->authorize('orders.create', $order);

        $action->handle($request->user(), $order, $this->branchId($request), $request);

        return $this->backToLab($order->visit_id, 'Test removed.');
    }

    public function submitReport(SubmitLabReportRequest $request, Order $order, SubmitLabReport $action): RedirectResponse
    {
        $partial = $request->boolean('partial');

        $action->handle(
            $request->user(),
            $order,
            $this->branchId($request),
            $request->validated('rows'),
            $partial,
            $request,
        );

        return $this->backToLab($order->visit_id, $partial ? 'Partial results saved.' : 'Lab report submitted.');
    }

    public function returnToDoctor(Request $request, Visit $visit, ReturnToDoctor $action): RedirectResponse
    {
        $this->authorize('laboratory.results.enter', $visit);

        $action->handle($request->user(), $visit, $this->branchId($request), $request);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Patient queued back to the doctor.']);

        return to_route('laboratory.index');
    }

    private function branchId(Request $request): string
    {
        $branchId = $request->session()->get('branch_id');

        abort_unless(is_string($branchId), 403);

        return $branchId;
    }

    private function backToLab(string $visitId, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        parse_str((string) parse_url(url()->previous(), PHP_URL_QUERY), $previous);

        return to_route('laboratory.index', array_filter(['visit' => $visitId, 'room' => $previous['room'] ?? null]));
    }

    /** @return array<string, mixed> */
    private function serializeVisit(QueueEntry $entry): array
    {
        $visit = $entry->visit;
        $sponsored = $visit->payer?->type === 'sponsor';

        $orders = Order::query()
            ->where('facility_id', $entry->facility_id)
            ->where('visit_id', $entry->visit_id)
            ->where('status', '!=', 'cancelled')
            ->whereHas('service', fn (Builder $query): Builder => $query->where('category', 'laboratory'))
            ->with([
                'service.testComponents' => fn ($query) => $query
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('name'),
                'labResults',
                'orderedBy:id,name',
                'sampleCollector:id,name',
            ])
            ->orderBy('ordered_at')
            ->orderBy('id')
            ->get();

        $chargeStatus = Charge::query()
            ->where('facility_id', $entry->facility_id)
            ->where('charge_source_type', 'test_order')
            ->whereIn('charge_source_id', $orders->pluck('id'))
            ->pluck('status', 'charge_source_id');

        $today = now()->toDateString();
        $prices = Price::query()
            ->where('facility_id', $entry->facility_id)
            ->where(fn (Builder $query) => $query->whereNull('effective_from')->orWhereDate('effective_from', '<=', $today))
            ->where(fn (Builder $query) => $query->whereNull('effective_to')->orWhereDate('effective_to', '>=', $today))
            ->orderByDesc('effective_from')
            ->get()
            ->groupBy('service_id');

        return [
            'visit_id' => $entry->visit_id,
            'name' => $entry->patient->name,
            'patient_number' => $entry->patient->patient_number,
            'sex' => $entry->patient->sex,
            'age_years' => $entry->patient->date_of_birth?->age ?? $entry->patient->age_years,
            'emergency' => $visit->emergency,
            'payer' => ['name' => $visit->payer?->name ?? 'Cash', 'type' => $visit->payer?->type ?? 'cash'],
            'location' => $entry->room?->name,
            'sent_by_doctor' => $entry->return_room_id !== null,
            'orders' => $orders->map(fn (Order $order): array => [
                'id' => $order->id,
                'name' => $order->service->name,
                'status' => $order->status,
                'payment_status' => match (true) {
                    ($chargeStatus[$order->id] ?? null) === 'paid' => 'paid',
                    $visit->emergency => 'emergency',
                    $sponsored => 'insured',
                    default => 'unpaid',
                },
                'can_remove' => $order->status === 'ordered' && ($chargeStatus[$order->id] ?? 'pending') === 'pending',
                'ordered_at' => $order->ordered_at->toIso8601String(),
                'ordered_by' => $order->orderedBy->name,
                'clinical_notes' => $order->clinical_notes,
                'default_specimen' => $order->service->specimen,
                'sample' => $order->sample_collected_at === null ? null : [
                    'specimen' => $order->specimen,
                    'collected_at' => $order->sample_collected_at->toIso8601String(),
                    'received_at' => $order->sample_received_at?->toIso8601String(),
                    'turnaround_time' => $order->turnaround_time,
                    'turnaround_unit' => $order->turnaround_unit,
                    'condition' => $order->specimen_condition,
                    'tag' => $order->sample_tag,
                    'collected_by' => $order->sampleCollector?->name,
                ],
                'components' => $order->service->testComponents->map(function (TestComponent $component) use ($order): array {
                    $result = $order->labResults->firstWhere('test_component_id', $component->id);

                    return [
                        'id' => $component->id,
                        'name' => $component->name,
                        'unit' => $component->unit,
                        'lower_limit' => $component->lower_limit === null ? null : (float) $component->lower_limit,
                        'upper_limit' => $component->upper_limit === null ? null : (float) $component->upper_limit,
                        'reference_range' => $component->reference_range,
                        // A choice made without a typed value is stored in both columns; show it once.
                        'value' => $result === null || $result->result_value === $result->interpretation ? '' : $result->result_value,
                        'interpretation' => $result?->interpretation,
                        'is_anomalous' => (bool) $result?->is_anomalous,
                    ];
                })->values(),
            ])->values(),
            'services' => Service::query()
                ->where('facility_id', $entry->facility_id)
                ->where('category', 'laboratory')
                ->where('is_active', true)
                ->orderBy('name')
                ->get()
                ->map(function (Service $service) use ($prices, $visit): array {
                    $options = $prices->get($service->id, collect());
                    $price = $options->firstWhere('payer_id', $visit->payer_id) ?? $options->firstWhere('payer_id', null);

                    return [
                        'id' => $service->id,
                        'name' => $service->name,
                        'price' => $price === null ? null : $price->currency.' '.number_format((float) $price->amount, 2),
                    ];
                }),
        ];
    }

    public function collectSample(
        CollectSampleRequest $request,
        Order $order,
        CollectSample $action,
    ): RedirectResponse {
        $branchId = $request->session()->get('branch_id');

        abort_unless(is_string($branchId), 403);

        $action->handle(
            $request->user(),
            $order,
            $branchId,
            $request,
            $request->validated(),
        );

        return $this->backToLab($order->visit_id, 'Sample collection recorded.');
    }

    public function storeResult(
        StoreLabResultRequest $request,
        Order $order,
        EnterResult $action,
    ): RedirectResponse {
        $branchId = $request->session()->get('branch_id');

        abort_unless(is_string($branchId), 403);

        $action->handle(
            $request->user(),
            $order,
            $branchId,
            $request->validated(),
            $request,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Laboratory result saved.',
        ]);

        return to_route('laboratory.index');
    }

    public function approveResults(
        ApproveLabResultsRequest $request,
        Order $order,
        ApproveResults $action,
    ): RedirectResponse {
        $branchId = $request->session()->get('branch_id');

        abort_unless(is_string($branchId), 403);

        $action->handle(
            $request->user(),
            $order,
            $branchId,
            $request,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Results approved and sent to the doctor.',
        ]);

        return to_route('laboratory.index');
    }
}
