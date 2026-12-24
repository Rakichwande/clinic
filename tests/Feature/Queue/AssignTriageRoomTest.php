<?php

use App\Models\Branch;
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

function assignRoom(Branch $branch, string $name): Room
{
    return Room::withoutGlobalScopes()->where('branch_id', $branch->id)->where('name', $name)->firstOrFail();
}

function assignAs(object $test, string $username, string $room = 'Reception'): object
{
    session()->flush();

    return $test->actingAs(User::query()->where('username', $username)->firstOrFail())
        ->withSession(['branch_id' => $test->branch->id, 'room_id' => assignRoom($test->branch, $room)->id]);
}

function checkInWithoutRoom(object $test, string $number, string $payer): Visit
{
    $patient = Patient::withoutGlobalScopes()->where('patient_number', $number)->firstOrFail();

    assignAs($test, 'demo.reception')->post(route('patients.visits.store', $patient), [
        'payer_id' => Payer::withoutGlobalScopes()->where('code', $payer)->value('id'),
        'service_id' => Service::withoutGlobalScopes()->where('code', 'DEMO-CONSULT')->value('id'),
        'emergency' => false,
    ])->assertSessionHasNoErrors();

    return Visit::withoutGlobalScopes()->where('patient_id', $patient->id)->firstOrFail();
}

function sendToRoom(object $test, Visit $visit): object
{
    return assignAs($test, 'demo.reception')->post(route('queue.triage-room.store', $visit), [
        'room_id' => assignRoom($test->branch, 'Triage Room 2')->id,
        'skip_reason' => 'Test',
    ]);
}

function entryFor(Visit $visit): QueueEntry
{
    return QueueEntry::withoutGlobalScopes()->where('visit_id', $visit->id)->firstOrFail();
}

it('lets an insured patient be assigned a room that alone sees them', function () {
    $visit = checkInWithoutRoom($this, 'DEMO-0021', 'DEMO-INSURER');
    $sees = fn (string $room): bool => collect(assignAs($this, 'demo.nurse', $room)
        ->get(route('triage.index'))->viewData('page')['props']['queueEntries']['data'])
        ->contains(fn (array $row): bool => $row['visit']['id'] === $visit->id);

    expect($sees('Triage Room 2'))->toBeFalse();

    sendToRoom($this, $visit)->assertSessionHasNoErrors();

    expect($sees('Triage Room 2'))->toBeTrue()
        ->and($sees('Triage'))->toBeFalse();
});

it('blocks a cash patient until the fee is paid, then allows assignment', function () {
    $visit = checkInWithoutRoom($this, 'DEMO-0020', 'DEMO-CASH');

    sendToRoom($this, $visit)->assertSessionHasErrors('room_id');

    assignAs($this, 'demo.cashier', 'Cashier')->post(route('billing.invoices.store', $visit), ['currency' => 'SSP']);
    assignAs($this, 'demo.cashier', 'Cashier')->post(route('billing.payments.store', Invoice::withoutGlobalScopes()->where('visit_id', $visit->id)->firstOrFail()), [
        'method' => 'mobile_money', 'currency' => 'SSP', 'amount' => '15000.00',
        'reference' => 'T1', 'idempotency_key' => (string) Str::uuid(),
    ])->assertSessionHasNoErrors();

    expect(entryFor($visit))->status->toBe('waiting')
        ->room_id->toBe(assignRoom($this->branch, 'Reception')->id);

    sendToRoom($this, $visit)->assertSessionHasNoErrors();
    expect(entryFor($visit)->room_id)->toBe(assignRoom($this->branch, 'Triage Room 2')->id);
});

it('requires a room for emergencies and sorts them first on the queue', function () {
    checkInWithoutRoom($this, 'DEMO-0021', 'DEMO-INSURER');
    $patient = Patient::withoutGlobalScopes()->where('patient_number', 'DEMO-0023')->firstOrFail();
    $data = ['payer_id' => Payer::withoutGlobalScopes()->where('code', 'DEMO-CASH')->value('id'), 'emergency' => true];

    assignAs($this, 'demo.reception')->post(route('patients.visits.store', $patient), $data)
        ->assertSessionHasErrors('triage_room_id');
    assignAs($this, 'demo.reception')->post(route('patients.visits.store', $patient), [
        ...$data, 'triage_room_id' => assignRoom($this->branch, 'Triage Room 2')->id,
    ])->assertSessionHasNoErrors();

    $rows = collect(assignAs($this, 'demo.reception')->get(route('queue.index'))
        ->viewData('page')['props']['queueEntries']['data']);
    $position = fn (string $number): int => $rows->search(fn (array $row): bool => $row['patient']['patient_number'] === $number);

    // Older emergencies stay ahead; every emergency is ahead of everyone else.
    expect($position('DEMO-0023'))->toBeLessThan($position('DEMO-0021'))
        ->and($rows->pluck('emergency')->all())->toBe($rows->pluck('emergency')->sortDesc()->values()->all());
});

it('refuses assignment without the queue.send permission', function () {
    $visit = checkInWithoutRoom($this, 'DEMO-0021', 'DEMO-INSURER');

    assignAs($this, 'demo.nurse', 'Triage')->post(route('queue.triage-room.store', $visit), [
        'room_id' => assignRoom($this->branch, 'Triage')->id,
    ])->assertForbidden();
});
