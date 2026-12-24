<?php

namespace App\Http\Controllers;

use App\Actions\Queue\SendToQueue;
use App\Actions\Visits\AddChargeToVisit;
use App\Actions\Visits\StartVisit;
use App\Http\Requests\StoreVisitRequest;
use App\Models\Patient;
use App\Models\QueueEntry;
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

            $sendToQueue->handle($request->user(), $visit, $branchId, $request, $data['triage_room_id'] ?? null);
        });

        $entry = QueueEntry::query()->where('patient_id', $patient->id)->latest('queued_at')->latest('id')->first();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $entry?->status === 'awaiting_payment'
                ? 'Visit started. Send the patient to the cashier; they join triage after paying.'
                : ($entry?->room?->type === 'triage'
                    ? 'Visit started and patient sent to triage.'
                    : 'Visit started. Assign a triage room from the queue.'),
        ]);

        return to_route('queue.index');
    }
}
