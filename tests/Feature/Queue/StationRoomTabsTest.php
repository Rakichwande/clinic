<?php

use App\Actions\Queue\LeastBusyRoom;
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

function tabRoom(object $test, string $name, string $type): Room
{
    return Room::withoutGlobalScopes()->firstOrCreate(
        ['facility_id' => $test->branch->facility_id, 'branch_id' => $test->branch->id, 'name' => $name],
        ['type' => $type, 'is_active' => true],
    );
}

it('narrows each station page to the chosen room', function (string $route, string $type) {
    $room = tabRoom($this, 'Second room', $type);
    $props = $this->get(route($route, ['room' => $room->id]))->assertOk()->viewData('page')['props'];

    expect($props['selectedRoomId'])->toBe($room->id)
        ->and(collect($props['rooms'])->firstWhere('id', $room->id)['patients'])->toBe(0)
        ->and($props['patients'])->toBeEmpty();
})->with([
    ['laboratory.index', 'laboratory'],
    ['billing.index', 'billing'],
    ['pharmacy.index', 'pharmacy'],
]);

it('gives the next patient to the emptier room', function (string $name, string $type) {
    $first = tabRoom($this, $name, $type);
    $second = tabRoom($this, "{$name} 2", $type);

    expect(QueueEntry::withoutGlobalScopes()->where('room_id', $first->id)->exists())->toBeTrue()
        ->and(app(LeastBusyRoom::class)->handle($this->branch->facility_id, $this->branch->id, $type)->id)->toBe($second->id);
})->with([
    ['Laboratory', 'laboratory'],
    ['Cashier', 'billing'],
]);
