<?php

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Facility;
use App\Models\Patient;
use App\Models\QueueEntry;
use App\Models\Role;
use App\Models\User;
use App\Models\Visit;
use App\Models\Vital;

function triageTestUser(Facility $facility, array $permissions = ['triage.view', 'triage.record']): User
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

function triageQueueEntry(Facility $facility, Branch $branch, array $patientAttributes = []): QueueEntry
{
    $patient = Patient::factory()->create([
        'facility_id' => $facility->id,
        'branch_id' => $branch->id,
        ...$patientAttributes,
    ]);
    $visit = Visit::factory()->create([
        'facility_id' => $facility->id,
        'branch_id' => $branch->id,
        'patient_id' => $patient->id,
    ]);

    return QueueEntry::factory()->create([
        'facility_id' => $facility->id,
        'room_id' => testRoom($branch, 'triage')->id,
        'branch_id' => $branch->id,
        'patient_id' => $patient->id,
        'visit_id' => $visit->id,
    ]);
}

it('shows only waiting and triaged patients from the selected branch and facility', function () {
    $facility = Facility::factory()->create();
    $branch = Branch::factory()->create(['facility_id' => $facility->id]);
    $otherBranch = Branch::factory()->create(['facility_id' => $facility->id]);
    $queueEntry = triageQueueEntry($facility, $branch);
    triageQueueEntry($facility, $branch)->update(['status' => 'triaged']);
    triageQueueEntry($facility, $otherBranch);

    $otherFacility = Facility::factory()->create();
    $otherFacilityBranch = Branch::factory()->create(['facility_id' => $otherFacility->id]);
    triageQueueEntry($otherFacility, $otherFacilityBranch);

    $user = triageTestUser($facility);

    $this->actingAs($user)
        ->withSession(['branch_id' => $branch->id, 'room_id' => testRoom($branch, 'triage')->id])
        ->get(route('triage.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('triage/index')
            ->has('queueEntries.data', 2)
            ->where('queueEntries.data', fn ($entries) => collect($entries)->pluck('id')->contains($queueEntry->id))
            ->where('canRecordVitals', true));
});

it('records vitals, flags configured abnormal values, and removes the patient from the waiting queue', function () {
    config()->set('triage.vital_reference_ranges', [
        [
            'min_age_years' => 0,
            'max_age_years' => 5,
            'approved_by' => 'Clinic clinician',
            'approved_at' => '2026-12-15',
            'vitals' => [
                'temperature_c' => ['max' => 38.0],
            ],
        ],
    ]);

    $facility = Facility::factory()->create();
    $branch = Branch::factory()->create(['facility_id' => $facility->id]);
    $queueEntry = triageQueueEntry($facility, $branch, ['age_years' => 3, 'date_of_birth' => null]);
    $user = triageTestUser($facility);
    $visit = Visit::withoutGlobalScopes()->findOrFail($queueEntry->visit_id);

    $this->actingAs($user)
        ->withSession(['branch_id' => $branch->id, 'room_id' => testRoom($branch, 'triage')->id])
        ->post(route('visits.vitals.store', $visit), [
            'temperature_c' => 39.2,
            'pulse_rate' => 110,
            'pain_score' => 0,
            'notes' => 'Triage observation',
        ])
        ->assertRedirectToRoute('triage.index');

    $vital = Vital::withoutGlobalScopes()->where('visit_id', $visit->id)->firstOrFail();
    $queueEntry->refresh();
    $auditLog = AuditLog::query()->where('event', 'vitals.recorded')->firstOrFail();

    expect($vital->facility_id)->toBe($facility->id)
        ->and($vital->patient_id)->toBe($queueEntry->patient_id)
        ->and($vital->recorded_by)->toBe($user->id)
        ->and($vital->age_years)->toBe(3)
        ->and($vital->temperature_c)->toBe('39.2')
        ->and($vital->abnormal_flags)->toBe(['temperature_c'])
        ->and($queueEntry->status)->toBe('triaged')
        ->and($auditLog->metadata)->toBe(['visit_id' => $visit->id]);

    $this->assertModelExists($vital);
    $this->assertDatabaseCount('vitals', 1);
});

it('does not apply a configured range without clinician approval details', function () {
    config()->set('triage.vital_reference_ranges', [
        [
            'min_age_years' => 0,
            'max_age_years' => 5,
            'approved_by' => '',
            'approved_at' => '',
            'vitals' => [
                'temperature_c' => ['max' => 38.0],
            ],
        ],
    ]);

    $facility = Facility::factory()->create();
    $branch = Branch::factory()->create(['facility_id' => $facility->id]);
    $queueEntry = triageQueueEntry($facility, $branch, ['age_years' => 3, 'date_of_birth' => null]);
    $user = triageTestUser($facility);
    $visit = Visit::withoutGlobalScopes()->findOrFail($queueEntry->visit_id);

    $this->actingAs($user)
        ->withSession(['branch_id' => $branch->id, 'room_id' => testRoom($branch, 'triage')->id])
        ->post(route('visits.vitals.store', $visit), ['temperature_c' => 39.2])
        ->assertRedirectToRoute('triage.index');

    $vital = Vital::withoutGlobalScopes()->where('visit_id', $visit->id)->firstOrFail();

    expect($vital->abnormal_flags)->toBe([]);
});

it('does not flag a measurement outside its clinician-approved age band', function () {
    config()->set('triage.vital_reference_ranges', [
        [
            'min_age_years' => 0,
            'max_age_years' => 5,
            'approved_by' => 'Clinic clinician',
            'approved_at' => '2026-12-15',
            'vitals' => [
                'temperature_c' => ['max' => 38.0],
            ],
        ],
    ]);

    $facility = Facility::factory()->create();
    $branch = Branch::factory()->create(['facility_id' => $facility->id]);
    $queueEntry = triageQueueEntry($facility, $branch, ['age_years' => 8, 'date_of_birth' => null]);
    $user = triageTestUser($facility);
    $visit = Visit::withoutGlobalScopes()->findOrFail($queueEntry->visit_id);

    $this->actingAs($user)
        ->withSession(['branch_id' => $branch->id, 'room_id' => testRoom($branch, 'triage')->id])
        ->post(route('visits.vitals.store', $visit), ['temperature_c' => 39.2])
        ->assertRedirectToRoute('triage.index');

    $vital = Vital::withoutGlobalScopes()->where('visit_id', $visit->id)->firstOrFail();

    expect($vital->abnormal_flags)->toBe([]);
});

it('requires at least one vital measurement and leaves the queue unchanged on validation failure', function () {
    $facility = Facility::factory()->create();
    $branch = Branch::factory()->create(['facility_id' => $facility->id]);
    $queueEntry = triageQueueEntry($facility, $branch);
    $user = triageTestUser($facility);
    $visit = Visit::withoutGlobalScopes()->findOrFail($queueEntry->visit_id);

    $this->actingAs($user)
        ->withSession(['branch_id' => $branch->id, 'room_id' => testRoom($branch, 'triage')->id])
        ->from(route('triage.index'))
        ->post(route('visits.vitals.store', $visit), ['notes' => 'No measurements'])
        ->assertRedirect(route('triage.index'))
        ->assertSessionHasErrors([
            'vitals' => 'Record at least one vital measurement.',
        ]);

    $this->assertDatabaseCount('vitals', 0);
    $this->assertDatabaseHas('queue_entries', [
        'id' => $queueEntry->id,
        'status' => 'waiting',
    ]);
});

it('rejects oxygen saturation above one hundred percent', function () {
    $facility = Facility::factory()->create();
    $branch = Branch::factory()->create(['facility_id' => $facility->id]);
    $queueEntry = triageQueueEntry($facility, $branch);
    $user = triageTestUser($facility);
    $visit = Visit::withoutGlobalScopes()->findOrFail($queueEntry->visit_id);

    $this->actingAs($user)
        ->withSession(['branch_id' => $branch->id, 'room_id' => testRoom($branch, 'triage')->id])
        ->from(route('triage.index'))
        ->post(route('visits.vitals.store', $visit), ['oxygen_saturation' => 101])
        ->assertRedirect(route('triage.index'))
        ->assertSessionHasErrors([
            'oxygen_saturation' => 'The oxygen saturation field must not be greater than 100.',
        ]);

    $this->assertDatabaseCount('vitals', 0);
    $this->assertDatabaseHas('queue_entries', [
        'id' => $queueEntry->id,
        'status' => 'waiting',
    ]);
});

it('forbids recording vitals without the triage record permission', function () {
    $facility = Facility::factory()->create();
    $branch = Branch::factory()->create(['facility_id' => $facility->id]);
    $queueEntry = triageQueueEntry($facility, $branch);
    $user = triageTestUser($facility, ['triage.view']);
    $visit = Visit::withoutGlobalScopes()->findOrFail($queueEntry->visit_id);

    $this->actingAs($user)
        ->withSession(['branch_id' => $branch->id, 'room_id' => testRoom($branch, 'triage')->id])
        ->post(route('visits.vitals.store', $visit), ['temperature_c' => 37.0])
        ->assertForbidden();

    $this->assertDatabaseCount('vitals', 0);
});

it('returns not found when a user requests another facility visit', function () {
    $facility = Facility::factory()->create();
    $otherFacility = Facility::factory()->create();
    $otherBranch = Branch::factory()->create(['facility_id' => $otherFacility->id]);
    $queueEntry = triageQueueEntry($otherFacility, $otherBranch);
    $user = triageTestUser($facility);
    $visit = Visit::withoutGlobalScopes()->findOrFail($queueEntry->visit_id);

    $this->actingAs($user)
        ->withSession(['branch_id' => $otherBranch->id])
        ->post(route('visits.vitals.store', $visit), ['temperature_c' => 37.0])
        ->assertNotFound();

    $this->assertDatabaseCount('vitals', 0);
});
