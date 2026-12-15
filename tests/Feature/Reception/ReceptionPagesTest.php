<?php

use App\Models\Branch;
use App\Models\Facility;
use App\Models\Patient;
use App\Models\QueueEntry;
use App\Models\Role;
use App\Models\User;
use App\Models\Visit;

function receptionPageUser(Facility $facility, array $permissions): User
{
    $role = Role::factory()->create([
        'facility_id' => $facility->id,
        'permissions' => $permissions,
    ]);

    return User::factory()->create([
        'facility_id' => $facility->id,
        'role_id' => $role->id,
    ]);
}

it('renders the reception page and only matching patients from the current facility', function () {
    $facility = Facility::factory()->create();
    $branch = Branch::factory()->create(['facility_id' => $facility->id]);
    $patient = Patient::factory()->create([
        'facility_id' => $facility->id,
        'branch_id' => $branch->id,
        'name' => 'Akau Deng',
        'patient_number' => 'P-0000000001',
    ]);
    $otherFacility = Facility::factory()->create();
    $otherBranch = Branch::factory()->create(['facility_id' => $otherFacility->id]);
    Patient::factory()->create([
        'facility_id' => $otherFacility->id,
        'branch_id' => $otherBranch->id,
        'name' => 'Akau Other',
    ]);
    $user = receptionPageUser($facility, [
        'patients.view',
        'patients.create',
        'visits.create',
        'queue.view',
        'queue.send',
    ]);

    $this->actingAs($user)
        ->withSession(['branch_id' => $branch->id])
        ->get(route('patients.index', ['search' => 'Akau']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('patients/index')
            ->where('search', 'Akau')
            ->has('patients', 1)
            ->where('patients.0.id', $patient->id)
            ->where('patients.0.name', 'Akau Deng'));
});

it('forbids reception access without the patient view permission', function () {
    $facility = Facility::factory()->create();
    $branch = Branch::factory()->create(['facility_id' => $facility->id]);
    $user = receptionPageUser($facility, []);

    $this->actingAs($user)
        ->withSession(['branch_id' => $branch->id])
        ->get(route('patients.index'))
        ->assertForbidden();
});

it('renders the waiting queue with only waiting entries from the selected branch', function () {
    $facility = Facility::factory()->create();
    $branch = Branch::factory()->create(['facility_id' => $facility->id]);
    $otherBranch = Branch::factory()->create(['facility_id' => $facility->id]);
    $patient = Patient::factory()->create([
        'facility_id' => $facility->id,
        'branch_id' => $branch->id,
    ]);
    $visit = Visit::factory()->create([
        'facility_id' => $facility->id,
        'branch_id' => $branch->id,
        'patient_id' => $patient->id,
        'emergency' => true,
    ]);
    QueueEntry::factory()->create([
        'facility_id' => $facility->id,
        'branch_id' => $branch->id,
        'visit_id' => $visit->id,
        'patient_id' => $patient->id,
        'emergency' => true,
    ]);
    $otherPatient = Patient::factory()->create([
        'facility_id' => $facility->id,
        'branch_id' => $otherBranch->id,
    ]);
    $otherVisit = Visit::factory()->create([
        'facility_id' => $facility->id,
        'branch_id' => $otherBranch->id,
        'patient_id' => $otherPatient->id,
    ]);
    QueueEntry::factory()->create([
        'facility_id' => $facility->id,
        'branch_id' => $otherBranch->id,
        'visit_id' => $otherVisit->id,
        'patient_id' => $otherPatient->id,
    ]);
    $user = receptionPageUser($facility, ['queue.view']);

    $this->actingAs($user)
        ->withSession(['branch_id' => $branch->id])
        ->get(route('queue.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('queue/index')
            ->has('queueEntries.data', 1)
            ->where('queueEntries.data.0.patient.id', $patient->id)
            ->where('queueEntries.data.0.emergency', true));
});

it('forbids queue access without the queue view permission', function () {
    $facility = Facility::factory()->create();
    $branch = Branch::factory()->create(['facility_id' => $facility->id]);
    $user = receptionPageUser($facility, []);

    $this->actingAs($user)
        ->withSession(['branch_id' => $branch->id])
        ->get(route('queue.index'))
        ->assertForbidden();
});
