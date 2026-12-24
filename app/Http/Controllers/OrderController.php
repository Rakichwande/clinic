<?php

namespace App\Http\Controllers;

use App\Actions\Laboratory\SendToLab;
use App\Actions\Orders\OrderTest;
use App\Http\Requests\StoreTestOrderRequest;
use App\Models\Visit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class OrderController extends Controller
{
    public function store(
        StoreTestOrderRequest $request,
        Visit $visit,
        OrderTest $action,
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
            'message' => 'Test ordered and charge added to the visit.',
        ]);

        return to_route('visits.consultations.show', $visit);
    }

    public function sendToLab(Request $request, Visit $visit, SendToLab $action): RedirectResponse
    {
        $this->authorize('orders.create', $visit);

        $branchId = $request->session()->get('branch_id');

        abort_unless(is_string($branchId), 403);

        $destination = $action->handle($request->user(), $visit, $branchId, $request);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $destination === 'billing'
                ? 'Patient queued to the cashier to pay, then the lab.'
                : 'Patient queued to the laboratory.',
        ]);

        return to_route('consultations.index');
    }
}
