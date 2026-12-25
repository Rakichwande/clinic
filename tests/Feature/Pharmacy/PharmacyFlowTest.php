<?php

use App\Models\Batch;
use App\Models\Charge;
use App\Models\Invoice;
use App\Models\Payer;
use App\Models\Prescription;
use App\Models\Product;
use App\Models\QueueEntry;
use App\Models\Room;
use App\Models\User;
use App\Models\Visit;
use Database\Seeders\InteractiveDemoSeeder;
use Illuminate\Support\Str;

beforeEach(function () {
    app(InteractiveDemoSeeder::class)->run();
    $this->product = Product::withoutGlobalScopes()->where('code', 'DEMO-PARA-500')->firstOrFail();
});

function rx(object $test, string $user, string $roomType, Visit $visit): object
{
    session()->flush();
    $room = Room::withoutGlobalScopes()->where('branch_id', $visit->branch_id)->where('type', $roomType)->orderBy('name')->firstOrFail();

    return $test->actingAs(User::query()->where('username', $user)->firstOrFail())
        ->withSession(['branch_id' => $visit->branch_id, 'room_id' => $room->id]);
}

/** A consulted patient, in the doctor's room, with no other bills or lab work. */
function rxVisit(string $payerType): Visit
{
    $entry = QueueEntry::withoutGlobalScopes()->where('status', 'consulted')->whereNull('return_room_id')->firstOrFail();
    $visit = Visit::withoutGlobalScopes()->findOrFail($entry->visit_id);
    $visit->forceFill(['payer_id' => Payer::withoutGlobalScopes()->where('type', $payerType)->value('id'), 'emergency' => false])->save();
    Charge::withoutGlobalScopes()->where('visit_id', $visit->id)->update(['status' => 'paid']);
    DB::table('orders')->where('visit_id', $visit->id)->update(['status' => 'completed']);
    $entry->update(['room_id' => Room::withoutGlobalScopes()->where('branch_id', $visit->branch_id)->where('type', 'consultation')->orderBy('name')->value('id')]);

    return $visit;
}

function rxPrescribe(object $test, Visit $visit): Prescription
{
    rx($test, 'demo.admin', 'consultation', $visit)->post(route('visits.prescriptions.store', $visit), [
        'source' => 'stock', 'product_id' => $test->product->id, 'dose' => '1', 'route' => 'oral',
        'frequency' => 'daily', 'duration' => '1 day', 'quantity' => '1',
    ])->assertSessionHasNoErrors();

    return Prescription::withoutGlobalScopes()->where('visit_id', $visit->id)
        ->whereNotIn('id', $test->seen ?? [])->where('status', 'prescribed')->latest('created_at')->latest('id')->firstOrFail();
}

function rxCharge(Prescription $line): Charge
{
    return Charge::withoutGlobalScopes()->where('charge_source_id', $line->id)->firstOrFail();
}

function rxBill(object $test, Visit $visit, array $lines, bool $pay): void
{
    rx($test, 'demo.cashier', 'billing', $visit)->post(route('billing.invoices.store', $visit), [
        'currency' => 'SSP', 'claim_id' => 'CLM-TEST', 'selecting' => '1', 'charge_ids' => array_map(fn ($line) => rxCharge($line)->id, $lines),
    ])->assertSessionHasNoErrors();

    if ($pay) {
        $invoice = Invoice::withoutGlobalScopes()->where('visit_id', $visit->id)->latest('invoice_number')->firstOrFail();
        rx($test, 'demo.cashier', 'billing', $visit)->post(route('billing.payments.store', $invoice), [
            'method' => 'mobile_money', 'currency' => 'SSP', 'amount' => $invoice->total_amount,
            'reference' => 'T', 'idempotency_key' => (string) Str::uuid(),
        ])->assertSessionHasNoErrors();
    }
}

it('takes a cash patient through billing and pharmacy, one complete line at a time', function () {
    $visit = rxVisit('cash');
    $first = rxPrescribe($this, $visit);
    $this->seen = [$first->id];
    $second = rxPrescribe($this, $visit);
    $stock = fn (): float => (float) Batch::withoutGlobalScopes()->where('product_id', $this->product->id)->sum('quantity_on_hand');
    $before = $stock();

    rx($this, 'demo.admin', 'consultation', $visit)->post(route('visits.to-billing', $visit))->assertSessionHasNoErrors();
    // Nothing billed yet, so the cashier cannot send them on.
    rx($this, 'demo.cashier', 'billing', $visit)->post(route('visits.to-pharmacy', $visit))->assertSessionHasErrors('visit');

    rxBill($this, $visit, [$first], pay: false);
    // A cash invoice without a receipt is not enough.
    rx($this, 'demo.cashier', 'billing', $visit)->post(route('visits.to-pharmacy', $visit))->assertSessionHasErrors('visit');
    $invoice = Invoice::withoutGlobalScopes()->where('visit_id', $visit->id)->latest('invoice_number')->firstOrFail();
    rx($this, 'demo.cashier', 'billing', $visit)->post(route('billing.payments.store', $invoice), [
        'method' => 'mobile_money', 'currency' => 'SSP', 'amount' => $invoice->total_amount,
        'reference' => 'T', 'idempotency_key' => (string) Str::uuid(),
    ]);
    rx($this, 'demo.cashier', 'billing', $visit)->post(route('visits.to-pharmacy', $visit))->assertSessionHasNoErrors();

    rx($this, 'demo.pharmacist', 'pharmacy', $visit)->post(route('visits.dispense', [$visit, $second]))->assertSessionHasErrors('prescription');
    rx($this, 'demo.pharmacist', 'pharmacy', $visit)->post(route('visits.finalize', $visit))->assertSessionHasErrors('visit');
    rx($this, 'demo.pharmacist', 'pharmacy', $visit)->post(route('visits.dispense', [$visit, $first]))->assertSessionHasNoErrors();
    expect($stock())->toBe($before - 1);

    // The unpaid line goes back to the cashier and the visit stays open.
    rx($this, 'demo.pharmacist', 'pharmacy', $visit)->post(route('visits.finalize', $visit))->assertSessionHasNoErrors();
    expect($visit->refresh()->status)->toBe('open')
        ->and(QueueEntry::withoutGlobalScopes()->where('visit_id', $visit->id)->first()->room->type)->toBe('billing');

    rxBill($this, $visit, [$second], pay: true);
    rx($this, 'demo.cashier', 'billing', $visit)->post(route('visits.to-pharmacy', $visit))->assertSessionHasNoErrors();
    rx($this, 'demo.pharmacist', 'pharmacy', $visit)->post(route('visits.dispense', [$visit, $second]))->assertSessionHasNoErrors();
    rx($this, 'demo.pharmacist', 'pharmacy', $visit)->post(route('visits.finalize', $visit))->assertSessionHasNoErrors();

    expect($visit->refresh()->status)->toBe('closed')
        ->and(QueueEntry::withoutGlobalScopes()->where('visit_id', $visit->id)->value('status'))->toBe('completed');
});

it('lets an insured patient collect on an invoice', function () {
    $visit = rxVisit('sponsor');
    $line = rxPrescribe($this, $visit);
    rx($this, 'demo.admin', 'consultation', $visit)->post(route('visits.to-billing', $visit));
    rxBill($this, $visit, [$line], pay: false);
    rx($this, 'demo.cashier', 'billing', $visit)->post(route('visits.to-pharmacy', $visit))->assertSessionHasNoErrors();
    rx($this, 'demo.pharmacist', 'pharmacy', $visit)->post(route('visits.dispense', [$visit, $line]))->assertSessionHasNoErrors();
    rx($this, 'demo.pharmacist', 'pharmacy', $visit)->post(route('visits.finalize', $visit))->assertSessionHasNoErrors();

    expect($visit->refresh()->status)->toBe('closed');
});

it('sends a problem back to the doctor with the reason', function () {
    $visit = rxVisit('sponsor');
    $line = rxPrescribe($this, $visit);
    rx($this, 'demo.admin', 'consultation', $visit)->post(route('visits.to-billing', $visit));
    rxBill($this, $visit, [$line], pay: false);
    rx($this, 'demo.cashier', 'billing', $visit)->post(route('visits.to-pharmacy', $visit));
    rx($this, 'demo.pharmacist', 'pharmacy', $visit)
        ->post(route('visits.send-back', $visit), ['to' => 'consultation', 'note' => 'Out of stock'])->assertSessionHasNoErrors();

    $entry = QueueEntry::withoutGlobalScopes()->where('visit_id', $visit->id)->firstOrFail();
    expect($entry->room->type)->toBe('consultation')->and($entry->handover_note)->toBe('Out of stock')
        ->and(QueueEntry::withoutGlobalScopes()->awaitingDoctor()->whereKey($entry->id)->exists())->toBeTrue();
});

it('finishes a visit without medicines only when nothing is owed', function () {
    $visit = rxVisit('cash');
    Charge::withoutGlobalScopes()->where('visit_id', $visit->id)->limit(1)->update(['status' => 'pending']);
    $finish = fn () => rx($this, 'demo.admin', 'consultation', $visit)->post(route('visits.close', $visit));

    $finish()->assertSessionHasErrors('visit');
    Charge::withoutGlobalScopes()->where('visit_id', $visit->id)->update(['status' => 'paid']);
    $finish()->assertSessionHasNoErrors();

    expect($visit->refresh()->status)->toBe('closed');
});

it('holds billed stock so it cannot be sold twice', function () {
    $visit = rxVisit('sponsor');
    $line = rxPrescribe($this, $visit);
    $other = rxPrescribe($this, tap($visit, fn () => $this->seen = [$line->id]));
    rxBill($this, $visit, [$line], pay: false);
    // Leave exactly the one unit that is already billed.
    Batch::withoutGlobalScopes()->where('product_id', $this->product->id)->update(['quantity_on_hand' => 0]);
    Batch::withoutGlobalScopes()->where('product_id', $this->product->id)->whereDate('expiry_date', '>=', today())->limit(1)->update(['quantity_on_hand' => 1]);

    rx($this, 'demo.cashier', 'billing', $visit)->post(route('billing.invoices.store', $visit), [
        'currency' => 'SSP', 'selecting' => '1', 'charge_ids' => [rxCharge($other)->id],
    ])->assertSessionHasErrors('charge_ids');
});

it('takes a line bought outside off the bill and keeps it printable', function () {
    $visit = rxVisit('cash');
    $line = rxPrescribe($this, $visit);
    rx($this, 'demo.admin', 'consultation', $visit)->post(route('visits.to-billing', $visit));
    rx($this, 'demo.cashier', 'billing', $visit)->post(route('visits.outside', [$visit, $line]))->assertSessionHasNoErrors();

    expect($line->refresh())->product_id->toBeNull()->external_name->not->toBeNull()
        ->and(rxCharge($line)->status)->toBe('void');
    rx($this, 'demo.cashier', 'billing', $visit)->get(route('visits.prescriptions.print', [$visit, $line]))->assertOk();
    rx($this, 'demo.cashier', 'billing', $visit)->post(route('visits.close', $visit))->assertSessionHasNoErrors();
});
