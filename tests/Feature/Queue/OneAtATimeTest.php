<?php

use App\Models\Branch;
use App\Models\Patient;
use App\Models\Payer;
use App\Models\QueueEntry;
use App\Models\Room;
use App\Models\Service;
use App\Models\User;
use App\Models\Visit;
use Database\Seeders\InteractiveDemoSeeder;

beforeEach(function () {
    app(InteractiveDemoSeeder::class)->run();
    $this->branch = Branch::withoutGlobalScopes()->where('code', 'MAIN')->firstOrFail();
    // A fresh room, so demo patients cannot occupy it.
    $this->room = Room::withoutGlobalScopes()->create([
        'facility_id' => $this->branch->facility_id, 'branch_id' => $this->branch->id,
        'name' => 'Triage Room 9', 'type' => 'triage', 'is_active' => true,
    ]);
});

function oneAs(object $test): object
{
    session()->flush();
    $reception = Room::withoutGlobalScopes()->where('branch_id', $test->branch->id)->where('type', 'reception')->firstOrFail();

    return $test->actingAs(User::query()->where('username', 'demo.reception')->firstOrFail())
        ->withSession(['branch_id' => $test->branch->id, 'room_id' => $reception->id]);
}

function oneCheckIn(object $test, string $number, bool $emergency = false): Visit
{
    $patient = Patient::withoutGlobalScopes()->where('patient_number', $number)->firstOrFail();
    oneAs($test)->post(route('patients.visits.store', $patient), [
        'payer_id' => Payer::withoutGlobalScopes()->where('code', 'DEMO-INSURER')->value('id'),
        'service_id' => Service::withoutGlobalScopes()->where('code', 'DEMO-CONSULT')->value('id'),
        'triage_room_id' => $test->room->id,
        'emergency' => $emergency,
    ])->assertSessionHasNoErrors();

    return Visit::withoutGlobalScopes()->where('patient_id', $patient->id)->firstOrFail();
}

function oneSend(object $test, Visit $visit, ?string $reason = 'Test', ?string $room = 'default'): object
{
    return oneAs($test)->post(route('queue.triage-room.store', $visit), [
        'room_id' => $room === 'default' ? $test->room->id : $room,
        'skip_reason' => $reason,
    ]);
}

function oneRoom(Visit $visit): ?string
{
    return QueueEntry::withoutGlobalScopes()->where('visit_id', $visit->id)->value('room_id');
}

it('leaves non-emergencies on the queue whatever reception sends', function () {
    expect(oneRoom(oneCheckIn($this, 'DEMO-0020')))->not->toBe($this->room->id);
});

it('holds one patient per triage room until they leave or are returned', function () {
    [$first, $second] = [oneCheckIn($this, 'DEMO-0020'), oneCheckIn($this, 'DEMO-0021')];

    oneSend($this, $first)->assertSessionHasNoErrors();
    oneSend($this, $second)->assertSessionHasErrors('room_id');
    oneSend($this, $first, null, null)->assertSessionHasNoErrors();
    oneSend($this, $second)->assertSessionHasNoErrors();

    expect(oneRoom($second))->toBe($this->room->id);
});

it('lets an emergency into an occupied room', function () {
    oneSend($this, oneCheckIn($this, 'DEMO-0020'))->assertSessionHasNoErrors();

    expect(oneRoom(oneCheckIn($this, 'DEMO-0021', emergency: true)))->toBe($this->room->id);
});

it('needs a reason to send someone out of turn', function () {
    $later = oneCheckIn($this, 'DEMO-0020');

    // Demo patients checked in before this one.
    oneSend($this, $later, null)->assertSessionHasErrors('skip_reason');
    oneSend($this, $later, 'Earlier patient stepped out')->assertSessionHasNoErrors();
});
