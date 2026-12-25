<?php

use App\Models\Diagnosis;
use App\Models\Icd11Code;
use App\Models\Order;
use App\Models\QueueEntry;
use App\Models\Room;
use App\Models\Service;
use App\Models\User;
use App\Models\Visit;
use Database\Seeders\InteractiveDemoSeeder;

function doctorAs(object $test, Visit $visit): object
{
    session()->flush();
    $roomId = QueueEntry::withoutGlobalScopes()->where('visit_id', $visit->id)->value('room_id');

    return $test->actingAs(User::query()->where('username', 'demo.admin')->firstOrFail())
        ->withSession(['branch_id' => $visit->branch_id, 'room_id' => $roomId]);
}

function doctorVisit(string $status): Visit
{
    $entry = QueueEntry::withoutGlobalScopes()->where('status', $status)->whereNull('return_room_id')->firstOrFail();
    $entry->update(['room_id' => Room::withoutGlobalScopes()->where('branch_id', $entry->branch_id)
        ->where('type', 'consultation')->orderBy('name')->value('id')]);

    return Visit::withoutGlobalScopes()->findOrFail($entry->visit_id);
}

it('imports the WHO file unaltered and searches it by code or words', function () {
    $this->artisan('icd:import')->assertSuccessful();

    expect(Icd11Code::query()->count())->toBeGreaterThan(10000)
        ->and(Icd11Code::query()->where('code', '1A00')->value('title'))->toBe('Cholera')
        ->and(Icd11Code::query()->where('chapter', 'X')->exists())->toBeFalse();

    app(InteractiveDemoSeeder::class)->run();
    $visit = doctorVisit('consulted');

    doctorAs($this, $visit)->getJson(route('icd11.search', ['q' => '1A00']))->assertJsonPath('0.title', 'Cholera');
    doctorAs($this, $visit)->getJson(route('icd11.search', ['q' => 'cholera']))->assertJsonFragment(['code' => '1A00']);
});

it('adds coded and uncoded diagnoses later without changing earlier ones', function () {
    app(InteractiveDemoSeeder::class)->run();
    Icd11Code::query()->insert(['code' => '1A00', 'title' => 'Cholera', 'chapter' => '01']);
    $visit = doctorVisit('consulted');
    $add = fn (array $data) => doctorAs($this, $visit)->post(route('visits.diagnoses.store', $visit), [...$data, 'type' => 'confirmed']);
    $before = Diagnosis::withoutGlobalScopes()->where('visit_id', $visit->id)->count();

    $add(['diagnosis' => 'Cholera', 'icd_code' => '1A00'])->assertSessionHasNoErrors();
    $add(['diagnosis' => 'Unclear fever', 'icd_code' => ''])->assertSessionHasNoErrors();
    $add(['diagnosis' => 'Made up', 'icd_code' => 'ZZ99'])->assertSessionHasErrors('icd_code');

    expect(Diagnosis::withoutGlobalScopes()->where('visit_id', $visit->id)->count())->toBe($before + 2)
        ->and(Diagnosis::withoutGlobalScopes()->where('icd_code', '1A00')->value('recorded_by'))->not->toBeNull();
});

it('orders tests and sends the patient on before the consultation is finished', function () {
    app(InteractiveDemoSeeder::class)->run();
    $visit = doctorVisit('triaged');
    $service = Service::withoutGlobalScopes()->where('category', 'laboratory')->firstOrFail();

    doctorAs($this, $visit)->post(route('visits.order-and-send', $visit), ['service_ids' => [$service->id]])
        ->assertSessionHasNoErrors();

    $entry = QueueEntry::withoutGlobalScopes()->where('visit_id', $visit->id)->firstOrFail();
    expect(Order::withoutGlobalScopes()->where('visit_id', $visit->id)->where('service_id', $service->id)->count())->toBe(1)
        ->and($entry->return_room_id)->not->toBeNull()
        ->and($entry->room->type)->toBeIn(['billing', 'laboratory']);
});
