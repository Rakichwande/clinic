<?php

use App\Models\Invoice;
use App\Models\Patient;
use App\Models\PatientMembership;
use App\Models\Payer;
use App\Models\Room;
use App\Models\Service;
use App\Models\User;
use App\Models\Visit;
use Database\Seeders\InteractiveDemoSeeder;
use Illuminate\Support\Str;

beforeEach(fn () => app(InteractiveDemoSeeder::class)->run());

function insAs(object $test, string $user, string $roomType): object
{
    session()->flush();
    $room = Room::withoutGlobalScopes()->where('type', $roomType)->orderBy('name')->firstOrFail();

    return $test->actingAs(User::query()->where('username', $user)->firstOrFail())
        ->withSession(['branch_id' => $room->branch_id, 'room_id' => $room->id]);
}

function insurer(): Payer
{
    return Payer::withoutGlobalScopes()->where('code', 'DEMO-INSURER')->firstOrFail();
}

function insCheckIn(object $test, string $number, ?string $member): object
{
    $patient = Patient::withoutGlobalScopes()->where('patient_number', $number)->firstOrFail();

    return insAs($test, 'demo.reception', 'reception')->post(route('patients.visits.store', $patient), [
        'payer_id' => insurer()->id, 'member_number' => $member, 'emergency' => false,
        'service_id' => Service::withoutGlobalScopes()->where('code', 'DEMO-CONSULT')->value('id'),
    ]);
}

function insVisit(string $number): Visit
{
    return Visit::withoutGlobalScopes()->where('status', 'open')
        ->where('patient_id', Patient::withoutGlobalScopes()->where('patient_number', $number)->value('id'))
        ->firstOrFail();
}

it('stores the insurer and member number at registration', function () {
    insAs($this, 'demo.reception', 'reception')->post(route('patients.store'), [
        'name' => 'Test Insured', 'sex' => 'female', 'age_years' => 30,
        'payer_id' => insurer()->id, 'member_number' => 'DEMO-MBR-NEW',
    ])->assertSessionHasNoErrors();

    expect(PatientMembership::withoutGlobalScopes()->where('member_number', 'DEMO-MBR-NEW')->exists())->toBeTrue();
});

it('asks for a member number only when none is on file', function () {
    PatientMembership::withoutGlobalScopes()->delete();
    insCheckIn($this, 'DEMO-0021', null)->assertSessionHasErrors('member_number');
    insCheckIn($this, 'DEMO-0021', 'DEMO-MBR-9')->assertSessionHasNoErrors();

    expect(insVisit('DEMO-0021')->member_number)->toBe('DEMO-MBR-9');
});

it('needs a claim ID, keeps the numbers as invoiced, prints, and takes no cash', function () {
    insCheckIn($this, 'DEMO-0021', 'DEMO-MBR-A')->assertSessionHasNoErrors();
    $visit = insVisit('DEMO-0021');
    $bill = fn (array $extra) => insAs($this, 'demo.cashier', 'billing')
        ->post(route('billing.invoices.store', $visit), ['currency' => 'SSP', ...$extra]);

    $bill([])->assertSessionHasErrors('claim_id');
    $bill(['claim_id' => 'CLM-1'])->assertSessionHasNoErrors();
    $invoice = Invoice::withoutGlobalScopes()->where('visit_id', $visit->id)->firstOrFail();
    PatientMembership::withoutGlobalScopes()->update(['member_number' => 'CHANGED']);

    expect($invoice)->claim_id->toBe('CLM-1')->member_number->toBe('DEMO-MBR-A');
    insAs($this, 'demo.cashier', 'billing')->get(route('billing.invoices.print', $invoice))
        ->assertInertia(fn ($page) => $page->where('invoice.claim_id', 'CLM-1')->where('invoice.member_number', 'DEMO-MBR-A'));
    insAs($this, 'demo.cashier', 'billing')->post(route('billing.payments.store', $invoice), [
        'method' => 'mobile_money', 'currency' => 'SSP', 'amount' => $invoice->total_amount,
        'reference' => 'X', 'idempotency_key' => (string) Str::uuid(),
    ])->assertSessionHasErrors('amount');
});

it('gives every demo insurer invoice a member number and claim ID', function () {
    $insured = Invoice::withoutGlobalScopes()->whereIn('payer_id', Payer::withoutGlobalScopes()->where('type', 'sponsor')->pluck('id'))->get();

    expect($insured->filter(fn (Invoice $invoice) => blank($invoice->claim_id) || blank($invoice->member_number)))->toBeEmpty();
});
