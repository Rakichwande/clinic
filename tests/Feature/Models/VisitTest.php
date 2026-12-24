<?php

use App\Models\Branch;
use App\Models\Facility;
use App\Models\Patient;
use App\Models\Payer;
use App\Models\User;
use App\Models\Visit;
use Carbon\CarbonInterface;

it('casts visit attributes and exposes patient branch and payer relationships', function () {
    $facility = Facility::factory()->create();
    $branch = Branch::factory()->create(['facility_id' => $facility->id]);
    $patient = Patient::factory()->create([
        'facility_id' => $facility->id,
        'branch_id' => $branch->id,
    ]);
    $payer = Payer::factory()->create(['facility_id' => $facility->id]);
    $visit = Visit::factory()->create([
        'facility_id' => $facility->id,
        'branch_id' => $branch->id,
        'patient_id' => $patient->id,
        'payer_id' => $payer->id,
        'emergency' => true,
        'started_at' => '2026-12-15 10:30:00',
    ]);

    $user = new User;
    $user->forceFill(['facility_id' => $facility->id]);
    $this->actingAs($user);

    expect($visit->started_at)->toBeInstanceOf(CarbonInterface::class)
        ->and($visit->emergency)->toBeTrue()
        ->and($visit->patient->is($patient))->toBeTrue()
        ->and($visit->branch->is($branch))->toBeTrue()
        ->and($visit->payer->is($payer))->toBeTrue();
});
