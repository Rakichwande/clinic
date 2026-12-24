<?php

use App\Models\Branch;
use App\Models\Facility;
use App\Models\Patient;
use App\Models\Role;
use App\Models\User;

function patientRegistrationUser(Facility $facility): User
{
    $role = Role::factory()->create([
        'facility_id' => $facility->id,
        'permissions' => ['patients.view', 'patients.create'],
    ]);

    return User::factory()->create([
        'facility_id' => $facility->id,
        'role_id' => $role->id,
    ]);
}

it('registers a patient with the next facility patient number and records an audit event', function () {
    $facility = Facility::factory()->create();
    $branch = Branch::factory()->create(['facility_id' => $facility->id]);
    $user = patientRegistrationUser($facility);
    Patient::factory()->create([
        'facility_id' => $facility->id,
        'branch_id' => $branch->id,
        'patient_number' => 'P-0000000042',
    ]);

    $this->actingAs($user)
        ->withSession(['branch_id' => $branch->id])
        ->post(route('patients.store'), [
            'name' => 'Amira Deng',
            'sex' => 'female',
            'national_id' => 'SS-123',
            'date_of_birth' => '2000-01-15',
            'age_years' => null,
            'age_estimated' => false,
            'phone' => '0920000000',
            'address' => 'Juba',
        ])
        ->assertRedirect();

    $patient = Patient::withoutGlobalScopes()
        ->where('facility_id', $facility->id)
        ->where('national_id', 'SS-123')
        ->firstOrFail();

    expect($patient->patient_number)->toBe('P-0000000043')
        ->and($patient->name)->toBe('Amira Deng')
        ->and($patient->branch_id)->toBe($branch->id);

    $this->assertDatabaseHas('audit_logs', [
        'facility_id' => $facility->id,
        'user_id' => $user->id,
        'event' => 'patients.registered',
        'subject_id' => $patient->id,
    ]);
});

it('warns when registration matches an existing national identifier or name and phone', function () {
    $facility = Facility::factory()->create();
    $branch = Branch::factory()->create(['facility_id' => $facility->id]);
    $user = patientRegistrationUser($facility);
    Patient::factory()->create([
        'facility_id' => $facility->id,
        'branch_id' => $branch->id,
        'name' => 'Existing Patient',
        'national_id' => 'SS-456',
        'phone' => '0921111111',
    ]);

    $this->actingAs($user)
        ->withSession(['branch_id' => $branch->id])
        ->post(route('patients.store'), [
            'name' => 'Different Name',
            'national_id' => 'SS-456',
            'phone' => '0922222222',
            'sex' => 'male',
            'age_years' => 30,
        ])
        ->assertRedirect()
        ->assertSessionHas('inertia.flash_data.toast.type', 'warning');

    $this->actingAs($user)
        ->withSession(['branch_id' => $branch->id])
        ->post(route('patients.store'), [
            'name' => 'Existing Patient',
            'phone' => '0921111111',
            'sex' => 'male',
            'age_years' => 30,
        ])
        ->assertRedirect()
        ->assertSessionHas('inertia.flash_data.toast.type', 'warning');

    expect(Patient::withoutGlobalScopes()
        ->where('facility_id', $facility->id)
        ->count())->toBe(3);
});

it('rejects a branch belonging to another facility', function () {
    $facility = Facility::factory()->create();
    $otherFacility = Facility::factory()->create();
    $otherBranch = Branch::factory()->create(['facility_id' => $otherFacility->id]);
    $user = patientRegistrationUser($facility);

    $this->actingAs($user)
        ->withSession(['branch_id' => $otherBranch->id])
        ->post(route('patients.store'), [
            'name' => 'Cross Facility Patient',
            'sex' => 'male',
            'age_years' => 30,
        ])
        ->assertNotFound();

    $this->assertDatabaseCount('patients', 0);
});
