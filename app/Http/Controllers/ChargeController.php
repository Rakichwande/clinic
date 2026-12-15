<?php

namespace App\Http\Controllers;

use App\Actions\Visits\AddChargeToVisit;
use App\Http\Requests\StoreChargeRequest;
use App\Models\Visit;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class ChargeController extends Controller
{
    public function store(
        StoreChargeRequest $request,
        Visit $visit,
        AddChargeToVisit $action,
    ): RedirectResponse {
        $action->handle(
            $request->user(),
            $visit,
            $request->string('service_id')->toString(),
            $request,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Consultation fee added to the visit.',
        ]);

        return to_route('queue.index');
    }
}
