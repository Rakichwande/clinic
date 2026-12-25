<?php

use App\Models\Charge;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Order;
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

function medAs(object $test, string $username, string $roomType, Visit $visit): object
{
    session()->flush();
    $room = Room::withoutGlobalScopes()->where('branch_id', $visit->branch_id)->where('type', $roomType)->orderBy('name')->firstOrFail();

    return $test->actingAs(User::query()->where('username', $username)->firstOrFail())
        ->withSession(['branch_id' => $visit->branch_id, 'room_id' => $room->id]);
}

function medVisit(): Visit
{
    $id = QueueEntry::withoutGlobalScopes()->where('status', 'consulted')->value('visit_id');

    $visit = Visit::withoutGlobalScopes()->findOrFail($id);
    // These tests take money at the cashier, so the visit is a cash one.
    $visit->forceFill(['payer_id' => Payer::withoutGlobalScopes()->where('type', 'cash')->value('id')])->save();

    return $visit;
}

function medPrescribe(object $test, Visit $visit, string $quantity = '2'): object
{
    return medAs($test, 'demo.admin', 'consultation', $visit)->post(route('visits.prescriptions.store', $visit), [
        'source' => 'stock', 'product_id' => $test->product->id, 'dose' => '1', 'route' => 'oral',
        'frequency' => 'daily', 'duration' => '2 days', 'quantity' => $quantity,
    ]);
}

function medCharge(Visit $visit): ?Charge
{
    return Charge::withoutGlobalScopes()->where('visit_id', $visit->id)->where('charge_source_type', 'prescription')->first();
}

it('charges a stock medicine once at the unit price', function () {
    $visit = medVisit();
    medPrescribe($this, $visit)->assertSessionHasNoErrors();

    expect(medCharge($visit))->quantity->toBe(2)->total_amount->toBe('100.00')->status->toBe('pending');
});

it('refuses part units and unpriced medicines without saving anything', function () {
    $visit = medVisit();
    medPrescribe($this, $visit, '1.5')->assertSessionHasErrors('quantity');
    $this->product->update(['service_id' => null]);
    medPrescribe($this, $visit)->assertSessionHasErrors('product_id');

    expect(medCharge($visit))->toBeNull()
        ->and(Prescription::withoutGlobalScopes()->where('visit_id', $visit->id)->where('product_id', $this->product->id)->count())->toBe(0);
});

it('lets the doctor cancel before invoicing', function () {
    $visit = medVisit();
    medPrescribe($this, $visit);
    $prescription = Prescription::withoutGlobalScopes()->findOrFail(medCharge($visit)->charge_source_id);

    medAs($this, 'demo.admin', 'consultation', $visit)
        ->delete(route('visits.prescriptions.destroy', [$visit, $prescription]))->assertSessionHasNoErrors();

    expect($prescription->refresh()->status)->toBe('cancelled')
        ->and(medCharge($visit)->status)->toBe('void');
});

it('lets the cashier void an invoiced medicine and keeps paid money safe', function () {
    $visit = medVisit();
    medPrescribe($this, $visit);
    medAs($this, 'demo.cashier', 'billing', $visit)->post(route('billing.invoices.store', $visit), ['currency' => 'SSP']);
    $invoice = Invoice::withoutGlobalScopes()->where('visit_id', $visit->id)->latest('invoice_number')->firstOrFail();
    $item = InvoiceItem::withoutGlobalScopes()->where('charge_id', medCharge($visit)->id)->firstOrFail();
    $void = fn () => medAs($this, 'demo.cashier', 'billing', $visit)
        ->post(route('billing.items.void', $item), ['reason' => 'Wrong medicine']);

    $void()->assertSessionHasNoErrors();
    expect($item->refresh()->status)->toBe('void')
        ->and(medCharge($visit)->status)->toBe('void')
        ->and(Prescription::withoutGlobalScopes()->findOrFail(medCharge($visit)->charge_source_id)->status)->toBe('cancelled');

    // A fully paid invoice refuses a void.
    $second = medVisit();
    medPrescribe($this, $second);
    medAs($this, 'demo.cashier', 'billing', $second)->post(route('billing.invoices.store', $second), ['currency' => 'SSP']);
    $invoice = Invoice::withoutGlobalScopes()->where('visit_id', $second->id)->latest('invoice_number')->firstOrFail();
    medAs($this, 'demo.cashier', 'billing', $second)->post(route('billing.payments.store', $invoice), [
        'method' => 'mobile_money', 'currency' => 'SSP', 'amount' => $invoice->total_amount,
        'reference' => 'T', 'idempotency_key' => (string) Str::uuid(),
    ])->assertSessionHasNoErrors();
    $paid = InvoiceItem::withoutGlobalScopes()->where('invoice_id', $invoice->id)->where('status', 'active')->latest('id')->firstOrFail();

    medAs($this, 'demo.cashier', 'billing', $second)
        ->post(route('billing.items.void', $paid), ['reason' => 'Late'])->assertSessionHasErrors();
    expect($paid->refresh()->status)->toBe('active');
});

it('lets the cashier void an unpaid lab test and cancels the order', function () {
    $charge = Charge::withoutGlobalScopes()->where('charge_source_type', 'test_order')->where('status', 'pending')
        ->whereIn('charge_source_id', Order::withoutGlobalScopes()->where('status', 'ordered')->select('id'))->firstOrFail();
    $visit = Visit::withoutGlobalScopes()->findOrFail($charge->visit_id);
    $url = route('billing.charges.void', $charge);

    medAs($this, 'demo.reception', 'reception', $visit)->post($url, ['reason' => 'x'])->assertForbidden();
    medAs($this, 'demo.cashier', 'billing', $visit)->post($url, ['reason' => 'Ordered by mistake'])->assertSessionHasNoErrors();

    expect($charge->refresh()->status)->toBe('void')
        ->and(Order::withoutGlobalScopes()->findOrFail($charge->charge_source_id)->status)->toBe('cancelled');
});

it('will not void a consultation fee', function () {
    $charge = Charge::withoutGlobalScopes()->where('charge_source_type', 'consultation')->where('status', 'pending')->firstOrFail();

    medAs($this, 'demo.cashier', 'billing', Visit::withoutGlobalScopes()->findOrFail($charge->visit_id))
        ->post(route('billing.charges.void', $charge), ['reason' => 'x'])->assertSessionHasErrors('reason');
});

it('settles the invoice when voiding leaves nothing owing', function () {
    $visit = medVisit();
    medPrescribe($this, $visit)->assertSessionHasNoErrors();
    medPrescribe($this, $visit, '1')->assertSessionHasNoErrors();
    medAs($this, 'demo.cashier', 'billing', $visit)->post(route('billing.invoices.store', $visit), ['currency' => 'SSP']);
    $invoice = Invoice::withoutGlobalScopes()->where('visit_id', $visit->id)->latest('invoice_number')->firstOrFail();
    $item = InvoiceItem::withoutGlobalScopes()->where('invoice_id', $invoice->id)->where('total_amount', '50.00')->firstOrFail();

    medAs($this, 'demo.cashier', 'billing', $visit)->post(route('billing.payments.store', $invoice), [
        'method' => 'mobile_money', 'currency' => 'SSP', 'reference' => 'T2',
        'amount' => number_format((float) $invoice->total_amount - 50, 2, '.', ''),
        'idempotency_key' => (string) Str::uuid(),
    ])->assertSessionHasNoErrors();
    medAs($this, 'demo.cashier', 'billing', $visit)
        ->post(route('billing.items.void', $item), ['reason' => 'Not needed'])->assertSessionHasNoErrors();

    expect($invoice->refresh()->status)->toBe('paid')
        ->and(Charge::withoutGlobalScopes()->whereIn('id', InvoiceItem::withoutGlobalScopes()
            ->where('invoice_id', $invoice->id)->where('status', 'active')->select('charge_id'))
            ->pluck('status')->unique()->all())->toBe(['paid']);
});
