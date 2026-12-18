<?php

namespace App\Http\Controllers;

use App\Actions\Laboratory\ApproveResults;
use App\Actions\Laboratory\CollectSample;
use App\Actions\Laboratory\EnterResult;
use App\Http\Requests\ApproveLabResultsRequest;
use App\Http\Requests\CollectSampleRequest;
use App\Http\Requests\StoreLabResultRequest;
use App\Models\Order;
use App\Models\TestComponent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LaboratoryController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('laboratory.view');

        $branchId = $request->session()->get('branch_id');

        abort_unless(is_string($branchId), 403);

        $facilityId = $request->user()->facility_id;
        $orders = Order::query()
            ->where('facility_id', $facilityId)
            ->where('branch_id', $branchId)
            ->whereIn('status', ['ordered', 'sample_collected'])
            ->whereHas(
                'service',
                fn (Builder $query): Builder => $query->where('category', 'laboratory'),
            )
            ->with([
                'patient:id,facility_id,patient_number,name',
                'service:id,facility_id,name',
                'service.testComponents' => fn (Builder $query): Builder => $query
                    ->orderBy('sort_order')
                    ->orderBy('name')
                    ->orderBy('id'),
                'labResults.enteredBy:id,name',
                'labResults.approvedBy:id,name',
                'orderedBy:id,name',
                'sampleCollector:id,name',
                'visit.payer:id,facility_id,name,type',
                'visit.charges:id,facility_id,visit_id,charge_source_type,charge_source_id,status',
            ])
            ->orderBy('ordered_at')
            ->orderBy('id')
            ->paginate(50)
            ->withQueryString()
            ->through(fn (Order $order): array => [
                'id' => $order->id,
                'status' => $order->status,
                'ordered_at' => $order->ordered_at->toIso8601String(),
                'ordered_by' => $order->orderedBy->name,
                'sample_collected_at' => $order->sample_collected_at?->toIso8601String(),
                'sample_collector' => $order->sampleCollector?->name,
                'patient' => [
                    'name' => $order->patient->name,
                    'patient_number' => $order->patient->patient_number,
                ],
                'service' => [
                    'name' => $order->service->name,
                ],
                'payment_status' => $order->visit->emergency
                    ? 'emergency'
                    : ($order->visit->payer === null || $order->visit->payer->type !== 'sponsor'
                        ? ($order->visit->charges
                            ->contains(fn ($charge): bool => $charge->charge_source_type === 'test_order'
                                && $charge->charge_source_id === $order->id
                                && $charge->status === 'paid')
                            ? 'paid'
                            : 'unpaid')
                        : 'exempt'),
                'components' => $order->service->testComponents
                    ->map(function (TestComponent $component) use ($order): array {
                        $result = $order->labResults
                            ->firstWhere('test_component_id', $component->id);

                        return [
                            'id' => $component->id,
                            'name' => $component->name,
                            'unit' => $component->unit,
                            'reference_range' => $component->reference_range,
                            'is_active' => $component->is_active,
                            'result' => $result === null ? null : [
                                'value' => $result->result_value,
                                'notes' => $result->notes,
                                'entered_by' => $result->enteredBy->name,
                                'entered_at' => $result->entered_at->toIso8601String(),
                                'approved_by' => $result->approvedBy?->name,
                                'approved_at' => $result->approved_at?->toIso8601String(),
                            ],
                        ];
                    }),
            ]);

        return Inertia::render('laboratory/index', [
            'orders' => $orders,
            'canCollectSamples' => $request->user()->can('laboratory.collect'),
            'canEnterResults' => $request->user()->can('laboratory.results.enter'),
            'canApproveResults' => $request->user()->can('laboratory.results.approve'),
        ]);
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
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Sample collection recorded.',
        ]);

        return to_route('laboratory.index');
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
