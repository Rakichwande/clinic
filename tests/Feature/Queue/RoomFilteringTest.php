<?php

use App\Models\Branch;
use App\Models\Charge;
use App\Models\Payer;
use App\Models\QueueEntry;
use App\Models\Room;
use App\Models\User;
use App\Models\Visit;
use Database\Seeders\InteractiveDemoSeeder;

beforeEach(function () {
    app(InteractiveDemoSeeder::class)->run();
    $this->branch = Branch::withoutGlobalScopes()->where('code', 'MAIN')->firstOrFail();
});

function filterRoom(object $test, string $name, string $type): Room
{
    return Room::withoutGlobalScopes()->firstOrCreate(
        ['facility_id' => $test->branch->facility_id, 'branch_id' => $test->branch->id, 'name' => $name],
        ['type' => $type, 'is_active' => true],
    );
}

/** @return array<string, mixed> */
function filterProps(object $test, string $route, ?Room $room): array
{
    session()->flush();

    return $test->actingAs(User::query()->where('username', 'demo.admin')->firstOrFail())
        ->withSession(['branch_id' => $test->branch->id, 'room_id' => $room?->id])
        ->get(route($route))->assertOk()->viewData('page')['props'];
}

it('shows a lab patient only in the lab room they were sent to', function () {
    $first = filterRoom($this, 'Laboratory', 'laboratory');
    $second = filterRoom($this, 'Laboratory 2', 'laboratory');
    $sent = QueueEntry::withoutGlobalScopes()->where('room_id', $first->id)->pluck('visit_id');

    expect($sent)->not->toBeEmpty();

    $inFirst = collect(filterProps($this, 'laboratory.index', $first)['patients'])->pluck('visit_id');
    $inSecond = collect(filterProps($this, 'laboratory.index', $second)['patients'])->pluck('visit_id');

    expect($inFirst)->toContain(...$sent->all())
        ->and($inSecond->intersect($sent))->toBeEmpty()
        ->and(filterProps($this, 'laboratory.index', null)['patients'])->toBeEmpty();
});

it('keeps unpaid cash tests off the lab list but on the cashier list', function () {
    $lab = filterRoom($this, 'Laboratory', 'laboratory');
    $cashier = filterRoom($this, 'Cashier', 'billing');
    $listed = fn (): array => collect(filterProps($this, 'laboratory.index', $lab)['patients'])->pluck('visit_id')->all();
    $cash = Payer::withoutGlobalScopes()->where('type', 'cash')->pluck('id');
    $visit = Visit::withoutGlobalScopes()->whereIn('id', $listed())->firstOrFail();
    $visit->forceFill(['payer_id' => $cash->first(), 'emergency' => false])->save();

    Charge::withoutGlobalScopes()->where('visit_id', $visit->id)
        ->where('charge_source_type', 'test_order')->update(['status' => 'pending']);

    expect($listed())->not->toContain($visit->id)
        ->and(collect(filterProps($this, 'billing.index', $cashier)['pendingVisits']['data'])->pluck('id'))
        ->toContain($visit->id);
});

it('hides a patient only from the other cashier', function () {
    $first = filterRoom($this, 'Cashier', 'billing');
    $second = filterRoom($this, 'Cashier 2', 'billing');
    $pending = fn (?Room $room) => collect(filterProps($this, 'billing.index', $room)['pendingVisits']['data'])->pluck('id');
    $queued = QueueEntry::withoutGlobalScopes()->where('room_id', $first->id)->where('status', 'awaiting_payment')->value('visit_id');

    expect($pending($first))->toContain($queued)
        ->and($pending($second))->not->toContain($queued)
        // Charges with no cashier queue are visible to every cashier.
        ->and($pending($second))->not->toBeEmpty()
        ->and($pending(null))->toBeEmpty();
});

it('shows source room and waiting time on the queue', function () {
    $row = filterProps($this, 'queue.index', null)['queueEntries']['data'][0];

    expect($row)->toHaveKeys(['from_room', 'waiting_minutes']);
});
