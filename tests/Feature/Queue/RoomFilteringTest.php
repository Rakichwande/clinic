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
function filterProps(object $test, string $route): array
{
    session()->flush();

    return $test->actingAs(User::query()->where('username', 'demo.admin')->firstOrFail())
        ->withSession(['branch_id' => $test->branch->id])
        ->get(route($route))->assertOk()->viewData('page')['props'];
}

it('lists patients from every lab room without signing in to one', function () {
    $first = filterRoom($this, 'Laboratory', 'laboratory');
    $second = filterRoom($this, 'Laboratory 2', 'laboratory');
    $sent = QueueEntry::withoutGlobalScopes()->where('room_id', $first->id)->pluck('visit_id');

    expect($sent)->not->toBeEmpty();

    QueueEntry::withoutGlobalScopes()->where('visit_id', $sent->first())->update(['room_id' => $second->id]);

    expect(collect(filterProps($this, 'laboratory.index')['patients'])->pluck('visit_id'))
        ->toContain(...$sent->all());
});

it('keeps unpaid cash tests off the lab list but on the cashier list', function () {
    $listed = fn (): array => collect(filterProps($this, 'laboratory.index')['patients'])->pluck('visit_id')->all();
    $cash = Payer::withoutGlobalScopes()->where('type', 'cash')->pluck('id');
    $visit = Visit::withoutGlobalScopes()->whereIn('id', $listed())->firstOrFail();
    $visit->forceFill(['payer_id' => $cash->first(), 'emergency' => false])->save();

    Charge::withoutGlobalScopes()->where('visit_id', $visit->id)
        ->where('charge_source_type', 'test_order')->update(['status' => 'pending']);

    expect($listed())->not->toContain($visit->id)
        ->and(collect(filterProps($this, 'billing.index')['pendingVisits']['data'])->pluck('id'))
        ->toContain($visit->id);
});

it('lists patients queued at any cashier', function () {
    $first = filterRoom($this, 'Cashier', 'billing');
    $second = filterRoom($this, 'Cashier 2', 'billing');
    $queued = QueueEntry::withoutGlobalScopes()->where('room_id', $first->id)->where('status', 'awaiting_payment')->value('visit_id');

    QueueEntry::withoutGlobalScopes()->where('visit_id', $queued)->update(['room_id' => $second->id]);

    expect(collect(filterProps($this, 'billing.index')['pendingVisits']['data'])->pluck('id'))->toContain($queued);
});

it('shows source room and waiting time on the queue', function () {
    $row = filterProps($this, 'queue.index')['queueEntries']['data'][0];

    expect($row)->toHaveKeys(['from_room', 'waiting_minutes']);
});
