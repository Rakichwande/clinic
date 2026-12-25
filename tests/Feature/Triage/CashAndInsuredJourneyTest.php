<?php

use App\Models\Branch;
use App\Models\Charge;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Payer;
use App\Models\QueueEntry;
use App\Models\Room;
use App\Models\Service;
use App\Models\User;
use App\Models\Visit;
use Database\Seeders\InteractiveDemoSeeder;
use Illuminate\Support\Str;

beforeEach(function () {
    app(InteractiveDemoSeeder::class)->run();
    $this->branch = Branch::withoutGlobalScopes()->where('code', 'MAIN')->firstOrFail();
});

function journeyRoom(Branch $branch, string $name): Room
{
    return Room::withoutGlobalScopes()->where('branch_id', $branch->id)->where('name', $name)->firstOrFail();
}

function journeyAs(object $test, string $username, string $room): object
{
    session()->flush();

    return $test->actingAs(User::query()->where('username', $username)->firstOrFail())
        ->withSession(['branch_id' => $test->branch->id, 'room_id' => journeyRoom($test->branch, $room)->id]);
}

function journeyCheckIn(object $test, string $number, string $payer, bool $emergency = false): Visit
{
    $patient = Patient::withoutGlobalScopes()->where('patient_number', $number)->firstOrFail();

    journeyAs($test, 'demo.reception', 'Reception')->post(route('patients.visits.store', $patient), [
        'payer_id' => Payer::withoutGlobalScopes()->where('code', $payer)->value('id'),
        'service_id' => Service::withoutGlobalScopes()->where('code', 'DEMO-CONSULT')->value('id'),
        'triage_room_id' => $emergency ? journeyRoom($test->branch, 'Triage Room 2')->id : null,
        'emergency' => $emergency,
    ])->assertSessionHasNoErrors();

    $visit = Visit::withoutGlobalScopes()->where('patient_id', $patient->id)->firstOrFail();

    // Anyone free to go is sent from the queue; cash patients are sent after paying.
    if (! $emergency && journeyEntry($visit)->status === 'waiting') {
        journeySend($test, $visit);
    }

    return $visit;
}

function journeySend(object $test, Visit $visit): void
{
    journeyAs($test, 'demo.reception', 'Reception')->post(route('queue.triage-room.store', $visit), [
        'room_id' => journeyRoom($test->branch, 'Triage Room 2')->id,
        'skip_reason' => 'Test',
    ])->assertSessionHasNoErrors();
}

function journeyEntry(Visit $visit): QueueEntry
{
    return QueueEntry::withoutGlobalScopes()->where('visit_id', $visit->id)->firstOrFail();
}

it('holds a cash patient at the cashier until the fee is paid', function () {
    $visit = journeyCheckIn($this, 'DEMO-0020', 'DEMO-CASH');
    $triage = journeyRoom($this->branch, 'Triage Room 2');

    expect(journeyEntry($visit)->status)->toBe('awaiting_payment');

    journeyAs($this, 'demo.nurse', 'Triage Room 2')
        ->post(route('visits.vitals.store', $visit), ['pulse_rate' => 80])
        ->assertSessionHasErrors('visit');

    journeyAs($this, 'demo.cashier', 'Cashier')
        ->post(route('billing.invoices.store', $visit), ['currency' => 'SSP'])
        ->assertSessionHasNoErrors();
    $invoice = Invoice::withoutGlobalScopes()->where('visit_id', $visit->id)->firstOrFail();
    $pay = fn (string $amount) => journeyAs($this, 'demo.cashier', 'Cashier')
        ->post(route('billing.payments.store', $invoice), [
            'method' => 'mobile_money',
            'currency' => 'SSP',
            'amount' => $amount,
            'reference' => 'T1',
            'idempotency_key' => (string) Str::uuid(),
        ])->assertSessionHasNoErrors();

    $pay('1000.00');
    expect(journeyEntry($visit)->status)->toBe('awaiting_payment');

    $pay('14000.00');
    expect(journeyEntry($visit))->status->toBe('waiting')->room_id->toBe(journeyRoom($this->branch, 'Reception')->id);
    journeySend($this, $visit);
    expect(journeyEntry($visit)->room_id)->toBe($triage->id);
});

it('lets insured patients be sent at once and emergencies go straight to their room', function () {
    $triage = journeyRoom($this->branch, 'Triage Room 2');

    foreach ([['DEMO-0021', 'DEMO-INSURER', false], ['DEMO-0023', 'DEMO-CASH', true]] as [$number, $payer, $emergency]) {
        expect(journeyEntry(journeyCheckIn($this, $number, $payer, $emergency)))
            ->status->toBe('waiting')
            ->room_id->toBe($triage->id);
    }
});

it('bills a triage procedure at the insurer price', function () {
    $visit = journeyCheckIn($this, 'DEMO-0021', 'DEMO-INSURER');
    $dressing = Service::withoutGlobalScopes()->where('code', 'DEMO-PROC-DRESS')->firstOrFail();

    journeyAs($this, 'demo.nurse', 'Triage Room 2')
        ->post(route('visits.procedures.store', $visit), ['service_id' => $dressing->id, 'quantity' => 2])
        ->assertSessionHasNoErrors();

    expect(Charge::withoutGlobalScopes()->where('visit_id', $visit->id)->where('charge_source_type', 'triage_procedure')->firstOrFail())
        ->total_amount->toBe('6000.00')
        ->status->toBe('pending');
});

it('rejects a procedure for a patient who is not in a triage room', function () {
    $visit = journeyCheckIn($this, 'DEMO-0020', 'DEMO-CASH');
    $dressing = Service::withoutGlobalScopes()->where('code', 'DEMO-PROC-DRESS')->firstOrFail();

    journeyAs($this, 'demo.nurse', 'Triage Room 2')
        ->post(route('visits.procedures.store', $visit), ['service_id' => $dressing->id, 'quantity' => 1])
        ->assertSessionHasErrors('service_id');
});

it('flags abnormal adult vitals when demo ranges are loaded', function () {
    config(['triage.vital_reference_ranges' => [[
        'min_age_years' => 18, 'max_age_years' => null, 'approved_by' => 'test', 'approved_at' => 'test',
        'vitals' => ['temperature_c' => ['max' => 37.5]],
    ]]]);
    $visit = journeyCheckIn($this, 'DEMO-0021', 'DEMO-INSURER');

    journeyAs($this, 'demo.nurse', 'Triage Room 2')->post(route('visits.vitals.store', $visit), ['temperature_c' => 39]);

    journeyAs($this, 'demo.nurse', 'Triage Room 2')->get(route('triage.index'))
        ->assertInertia(fn ($page) => $page->where(
            'queueEntries.data',
            fn ($rows): bool => collect($rows)->firstWhere('visit.id', $visit->id)['latest_vitals']['abnormal_flags'] === ['temperature_c'],
        ));
});
