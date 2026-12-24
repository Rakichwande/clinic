<?php

use App\Models\Branch;
use App\Models\Facility;
use App\Models\Patient;
use App\Models\User;
use Carbon\CarbonInterface;

it('casts patient attributes and exposes the branch and visits relationships', function () {
    $facility = Facility::factory()->create();
    $branch = Branch::factory()->create(['facility_id' => $facility->id]);
    $patient = Patient::factory()->create([
        'facility_id' => $facility->id,
        'branch_id' => $branch->id,
        'date_of_birth' => '2010-05-20',
        'age_years' => 16,
        'age_estimated' => true,
    ]);

    $user = new User;
    $user->forceFill(['facility_id' => $facility->id]);
    $this->actingAs($user);

    expect($patient->date_of_birth)->toBeInstanceOf(CarbonInterface::class)
        ->and($patient->age_years)->toBeInt()
        ->and($patient->age_estimated)->toBeTrue()
        ->and($patient->branch->is($branch))->toBeTrue()
        ->and($patient->visits()->count())->toBe(0);
});
