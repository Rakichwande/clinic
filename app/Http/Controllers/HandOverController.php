<?php

namespace App\Http\Controllers;

use App\Actions\Pharmacy\BilledForDispensing;
use App\Actions\Pharmacy\Dispense;
use App\Actions\Prescriptions\BuyOutside;
use App\Actions\Queue\HandOver;
use App\Actions\Queue\SignedInRoom;
use App\Actions\Visits\CloseVisit;
use App\Models\Prescription;
use App\Models\QueueEntry;
use App\Models\Room;
use App\Models\Visit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class HandOverController extends Controller
{
    public function __construct(private SignedInRoom $signedInRoom, private HandOver $handOver) {}

    public function toBilling(Request $request, Visit $visit): RedirectResponse
    {
        $room = $this->room($request, $visit, 'consultation', 'consultations.record');
        $this->handOver->handle($request->user(), $visit, $room->id, 'billing', null, $request);

        return $this->done('Patient sent to Billing.', 'consultations.index');
    }

    public function toPharmacy(Request $request, Visit $visit, BilledForDispensing $billed): RedirectResponse
    {
        $room = $this->room($request, $visit, 'billing', 'billing.create_invoice');
        $lines = $this->openLines($visit);
        $ready = $lines->filter(fn (Prescription $line): bool => $billed->check($visit, $line))->count();

        if ($ready === 0) {
            throw ValidationException::withMessages(['visit' => 'No medicine has a receipt or invoice yet.']);
        }

        $note = $ready < $lines->count() ? ($lines->count() - $ready).' medicine(s) not billed.' : null;
        $this->handOver->handle($request->user(), $visit, $room->id, 'pharmacy', $note, $request);

        return $this->done('Patient sent to Pharmacy.', 'billing.index');
    }

    public function dispense(Request $request, Visit $visit, string $prescription, Dispense $dispense): RedirectResponse
    {
        $room = $this->room($request, $visit, 'pharmacy', 'pharmacy.dispense');
        abort_unless(QueueEntry::query()->where('visit_id', $visit->id)->where('room_id', $room->id)->exists(), 404);
        $dispense->handle(
            $request->user(),
            Prescription::query()->where('visit_id', $visit->id)->whereKey($prescription)->firstOrFail(),
            $visit->branch_id,
            $request,
        );

        return $this->done('Medicine dispensed.', 'pharmacy.index');
    }

    /** Close the visit, or send what is left back to the cashier. */
    public function finalize(Request $request, Visit $visit, BilledForDispensing $billed, CloseVisit $close): RedirectResponse
    {
        $room = $this->room($request, $visit, 'pharmacy', 'pharmacy.dispense');

        if ($this->openLines($visit)->contains(fn (Prescription $line): bool => $billed->check($visit, $line))) {
            throw ValidationException::withMessages([
                'visit' => 'Dispense every billed medicine first, or send the patient back with a reason.',
            ]);
        }

        if (($reason = $close->blocker($visit)) === null) {
            $close->handle($request->user(), $visit, $request);

            return $this->done('Visit closed.', 'pharmacy.index');
        }

        $this->handOver->handle($request->user(), $visit, $room->id, 'billing', $reason, $request);

        return $this->done('Not finished: patient sent back to Billing.', 'pharmacy.index');
    }

    /** Pharmacist or cashier sends the patient back for a correction. */
    public function sendBack(Request $request, Visit $visit): RedirectResponse
    {
        $data = $request->validate(['to' => ['required', 'in:billing,consultation'], 'note' => ['required', 'string', 'max:1000']]);
        $pharmacy = $this->signedInRoom->ofType($request, 'pharmacy');
        [$type, $permission] = $pharmacy !== null ? ['pharmacy', 'pharmacy.dispense'] : ['billing', 'billing.create_invoice'];
        $room = $this->room($request, $visit, $type, $permission);
        abort_if($type === $data['to'], 422);
        $this->handOver->handle($request->user(), $visit, $room->id, $data['to'], $data['note'], $request);

        return $this->done('Patient sent back.', $type.'.index');
    }

    public function close(Request $request, Visit $visit, CloseVisit $close): RedirectResponse
    {
        $type = $this->signedInRoom->ofType($request, 'billing') !== null ? 'billing' : 'consultation';
        $room = $this->room($request, $visit, $type, $type === 'billing' ? 'billing.create_invoice' : 'consultations.record');
        abort_unless(QueueEntry::query()->where('visit_id', $visit->id)->where('room_id', $room->id)->exists(), 404);
        $close->handle($request->user(), $visit, $request);

        return $this->done('Visit closed.', $type === 'billing' ? 'billing.index' : 'consultations.index');
    }

    public function buyOutside(Request $request, Visit $visit, string $prescription, BuyOutside $action): RedirectResponse
    {
        $this->room($request, $visit, 'billing', 'billing.create_invoice');
        $action->handle($request->user(), Prescription::query()->where('visit_id', $visit->id)->whereKey($prescription)->firstOrFail(), $request);

        return $this->done('Marked to be bought outside.', 'billing.index');
    }

    private function openLines(Visit $visit): Collection
    {
        return Prescription::query()->where('visit_id', $visit->id)
            ->whereNotNull('product_id')->where('status', 'prescribed')->get();
    }

    private function room(Request $request, Visit $visit, string $type, string $permission): Room
    {
        abort_unless($request->user()->is_active && $request->user()->hasPermissionTo($permission), 403);
        abort_unless($visit->branch_id === $request->session()->get('branch_id'), 404);
        $room = $this->signedInRoom->ofType($request, $type);
        abort_if($room === null, 403, "Sign in to a {$type} room first.");

        return $room;
    }

    private function done(string $message, string $route): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return to_route($route);
    }
}
