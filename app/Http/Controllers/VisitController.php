<?php

namespace App\Http\Controllers;

use App\Actions\Queue\SendToQueue;
use App\Actions\Visits\AddChargeToVisit;
use App\Actions\Visits\StartVisit;
use App\Http\Requests\StoreVisitRequest;
use App\Models\Patient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class VisitController extends Controller
{
    public function store(
        StoreVisitRequest $request,
        Patient $patient,
        StartVisit $startVisit,
        AddChargeToVisit $addChargeToVisit,
        SendToQueue $sendToQueue,
    ): RedirectResponse {
        $this->authorize('queue.send', $patient);

        $branchId = $request->session()->get('branch_id');

        abort_unless(is_string($branchId), 403);

        $data = $request->validated();

        DB::transaction(function () use (
            $request,
            $patient,
            $startVisit,
            $addChargeToVisit,
            $sendToQueue,
            $branchId,
            $data,
        ): void {
            $visit = $startVisit->handle($request->user(), $patient, $branchId, $data, $request);

            if (filled($data['service_id'] ?? null)) {
                $addChargeToVisit->handle(
                    $request->user(),
                    $visit,
                    $data['service_id'],
                    $request,
                );
            }

            $sendToQueue->handle($request->user(), $visit, $branchId, $request);
        });

        Inertia::flash('toast', [
            'type' => filled($data['service_id'] ?? null) ? 'success' : 'warning',
            'message' => filled($data['service_id'] ?? null)
                ? 'Visit started, consultation fee added, and patient sent to the queue.'
                : 'Visit started and patient sent to the queue. Add the consultation fee before triage.',
        ]);

        return to_route('queue.index');
    }
}
