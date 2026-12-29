<?php

use App\Models\Branch;
use App\Models\QueueEntry;
use App\Models\Room;
use App\Models\User;
use Database\Seeders\InteractiveDemoSeeder;

beforeEach(function () {
    app(InteractiveDemoSeeder::class)->run();
    $this->branch = Branch::withoutGlobalScopes()->where('code', 'MAIN')->firstOrFail();
    $this->actingAs(User::query()->where('username', 'demo.admin')->firstOrFail())
        ->withSession(['branch_id' => $this->branch->id]);
});

function namedRoom(object $test, string $name): Room
{
    return Room::withoutGlobalScopes()->where('branch_id', $test->branch->id)->where('name', $name)->firstOrFail();
}

function roomData(object $test, string $name): array
{
    return ['branch_id' => $test->branch->id, 'name' => $name, 'type' => 'triage', 'is_active' => true];
}

it('adds, renames and deletes a triage room', function () {
    $this->post(route('setup.save', 'rooms'), roomData($this, 'Triage Room 4'))->assertSessionHasNoErrors();
    $room = namedRoom($this, 'Triage Room 4');

    $this->post(route('setup.save', ['rooms', $room->id]), roomData($this, 'Children triage'))->assertSessionHasNoErrors();
    $this->delete(route('setup.rooms.destroy', $room))->assertSessionHasNoErrors();

    expect(Room::withoutGlobalScopes()->whereKey($room->id)->exists())->toBeFalse();
});

it('refuses a repeated room name instead of failing', function () {
    $this->post(route('setup.save', 'rooms'), roomData($this, 'Triage Room 1'))->assertSessionHasErrors('name');

    $room = namedRoom($this, 'Triage Room 1');
    $this->post(route('setup.save', ['rooms', $room->id]), roomData($this, 'Triage Room 1'))->assertSessionHasNoErrors();
});

it('keeps a room that has patient records', function () {
    $room = namedRoom($this, 'Triage Room 1');

    $this->delete(route('setup.rooms.destroy', $room))->assertSessionHasErrors('room');

    expect($room->fresh())->not->toBeNull();
});

it('lets only administrators delete rooms', function () {
    $this->actingAs(User::query()->where('username', 'demo.nurse')->firstOrFail())
        ->delete(route('setup.rooms.destroy', namedRoom($this, 'Triage Room 1')))->assertForbidden();
});

it('seeds patients across the triage rooms and leaves one free', function () {
    $count = fn (string $name): int => QueueEntry::withoutGlobalScopes()->where('room_id', namedRoom($this, $name)->id)
        ->whereIn('status', ['waiting', 'triaged'])->count();

    // Room 1 holds a waiting patient and an emergency.
    expect([$count('Triage Room 1'), $count('Triage Room 2'), $count('Triage Room 3')])->toBe([2, 0, 1]);
});

it('shows all triage rooms or just the chosen one', function () {
    $room = namedRoom($this, 'Triage Room 3');
    $props = fn (array $query = []) => $this->get(route('triage.index', $query))->assertOk()->viewData('page')['props'];

    expect($props()['queueEntries']['data'])->toHaveCount(3)
        ->and(collect($props()['triageRooms'])->pluck('patients')->all())->toBe([2, 0, 1]);

    $one = $props(['room' => $room->id]);

    expect($one['selectedRoomId'])->toBe($room->id)
        ->and(collect($one['queueEntries']['data'])->pluck('room')->unique()->all())->toBe(['Triage Room 3']);
});

it('shows all consultation rooms or just the chosen one', function () {
    $room = namedRoom($this, 'Consultation Room 2');
    $props = fn (array $query = []) => $this->get(route('consultations.index', $query))->assertOk()->viewData('page')['props'];
    $all = $props();
    $one = $props(['room' => $room->id]);

    expect(collect($all['consultationRooms'])->sum('patients'))->toBe(count($all['queueEntries']['data']))
        ->and($one['selectedRoomId'])->toBe($room->id)
        ->and($one['queueEntries']['data'])->not->toBeEmpty()
        ->and(collect($one['queueEntries']['data'])->pluck('room')->unique()->all())->toBe(['Consultation Room 2']);
});
