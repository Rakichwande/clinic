<?php

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Consultation;
use App\Models\Diagnosis;
use App\Models\Facility;
use App\Models\Icd11Code;
use App\Models\Patient;
use App\Models\QueueEntry;
use App\Models\Role;
use App\Models\User;
use App\Models\Visit;
use App\Models\Vital;

function consultationTestUser(
    Facility $facility,
    array $permissions = ['consultations.view', 'consultations.record'],
): User {
    $role = Role::factory()->create([
        'facility_id' => $facility->id,
        'permissions' => $permissions,
    ]);

    return User::factory()->create([
        'facility_id' => $facility->id,
        'role_id' => $role->id,
    ]);
}

function triagedConsultationQueueEntry(Facility $facility, Branch $branch, ?Patient $patient = null): QueueEntry
{
    $patient ??= Patient::factory()->create([
        'facility_id' => $facility->id,
        'branch_id' => $branch->id,
    ]);
    $visit = Visit::factory()->create([
        'facility_id' => $facility->id,
        'branch_id' => $branch->id,
        'patient_id' => $patient->id,
    ]);

    return QueueEntry::factory()->create([
        'facility_id' => $facility->id,
        'room_id' => testRoom($branch, 'consultation')->id,
        'branch_id' => $branch->id,
        'visit_id' => $visit->id,
        'patient_id' => $patient->id,
        'status' => 'triaged',
    ]);
}

it('lists only triaged patients from the selected branch and facility', function () {
    $facility = Facility::factory()->create();
    $branch = Branch::factory()->create(['facility_id' => $facility->id]);
    $otherBranch = Branch::factory()->create(['facility_id' => $facility->id]);
    $queueEntry = triagedConsultationQueueEntry($facility, $branch);
    triagedConsultationQueueEntry($facility, $branch)->update(['status' => 'consulted']);
    triagedConsultationQueueEntry($facility, $otherBranch);

    $otherFacility = Facility::factory()->create();
    $otherFacilityBranch = Branch::factory()->create(['facility_id' => $otherFacility->id]);
    triagedConsultationQueueEntry($otherFacility, $otherFacilityBranch);

    $user = consultationTestUser($facility);

    $this->actingAs($user)
        ->withSession(['branch_id' => $branch->id, 'room_id' => testRoom($branch, 'consultation')->id])
        ->get(route('consultations.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('consultations/index')
            ->has('queueEntries.data', 1)
            ->where('queueEntries.data.0.id', $queueEntry->id)
            ->where('canRecordConsultation', true));
});

it('shows current vitals and previous visit notes and diagnoses', function () {
    $facility = Facility::factory()->create();
    $branch = Branch::factory()->create(['facility_id' => $facility->id]);
    $patient = Patient::factory()->create([
        'facility_id' => $facility->id,
        'branch_id' => $branch->id,
    ]);
    $previousVisit = Visit::factory()->create([
        'facility_id' => $facility->id,
        'branch_id' => $branch->id,
        'patient_id' => $patient->id,
        'started_at' => now()->subMonth(),
    ]);
    $currentQueueEntry = triagedConsultationQueueEntry($facility, $branch, $patient);
    $currentVisit = Visit::withoutGlobalScopes()->findOrFail($currentQueueEntry->visit_id);
    $user = consultationTestUser($facility);

    $previousConsultation = Consultation::factory()->create([
        'facility_id' => $facility->id,
        'branch_id' => $branch->id,
        'visit_id' => $previousVisit->id,
        'patient_id' => $patient->id,
        'clinician_id' => $user->id,
        'chief_complaint' => 'Previous headache',
    ]);
    Diagnosis::factory()->create([
        'facility_id' => $facility->id,
        'visit_id' => $previousVisit->id,
        'consultation_id' => $previousConsultation->id,
        'diagnosis' => 'Previous diagnosis',
        'type' => 'confirmed',
    ]);
    Vital::withoutGlobalScopes()->create([
        'recorded_at' => now(),
        'facility_id' => $facility->id,
        'branch_id' => $branch->id,
        'visit_id' => $currentVisit->id,
        'patient_id' => $patient->id,
        'pulse_rate' => 88,
    ]);

    $this->actingAs($user)
        ->withSession(['branch_id' => $branch->id, 'room_id' => testRoom($branch, 'consultation')->id])
        ->get(route('visits.consultations.show', $currentVisit))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('consultations/show')
            ->where('visit.patient.id', $patient->id)
            ->where('currentVitals.0.pulse_rate', 88)
            ->has('visitHistory', 1)
            ->where('visitHistory.0.consultations.0.chief_complaint', 'Previous headache')
            ->where('visitHistory.0.diagnoses.0.diagnosis', 'Previous diagnosis'));
});

it('records consultation notes and multiple diagnoses in one transaction', function () {
    $facility = Facility::factory()->create();
    $branch = Branch::factory()->create(['facility_id' => $facility->id]);
    $queueEntry = triagedConsultationQueueEntry($facility, $branch);
    $visit = Visit::withoutGlobalScopes()->findOrFail($queueEntry->visit_id);
    $user = consultationTestUser($facility, [
        'consultations.view',
        'consultations.record',
        'orders.create',
    ]);

    $this->actingAs($user)
        ->withSession(['branch_id' => $branch->id, 'room_id' => testRoom($branch, 'consultation')->id])
        ->post(route('visits.consultations.store', $visit), [
            'chief_complaint' => 'Fever for two days',
            'history' => 'Symptoms began two days ago.',
            'examination' => 'Patient is alert.',
            'assessment' => 'Assessment note.',
            'plan' => 'Review after tests.',
            'diagnoses' => [
                [
                    'diagnosis' => 'Provisional condition',
                    'icd_code' => tap('MG26', fn (string $code) => Icd11Code::query()->insert(['code' => $code, 'title' => 'Fever of other or unknown origin', 'chapter' => '21'])),
                    'type' => 'provisional',
                ],
                [
                    'diagnosis' => 'Confirmed condition',
                    'icd_code' => null,
                    'type' => 'confirmed',
                ],
            ],
        ])
        ->assertRedirectToRoute('visits.consultations.show', ['visit' => $visit->id]);

    $consultation = Consultation::withoutGlobalScopes()
        ->where('visit_id', $visit->id)
        ->firstOrFail();
    $queueEntry->refresh();
    $auditLog = AuditLog::query()
        ->where('event', 'consultations.recorded')
        ->firstOrFail();

    expect($consultation->facility_id)->toBe($facility->id)
        ->and($consultation->clinician_id)->toBe($user->id)
        ->and($consultation->chief_complaint)->toBe('Fever for two days')
        ->and($consultation->history)->toBe('Symptoms began two days ago.')
        ->and($consultation->diagnoses)->toHaveCount(2)
        ->and($queueEntry->status)->toBe('consulted')
        ->and($auditLog->metadata)->toBe([
            'visit_id' => $visit->id,
            'diagnosis_count' => 2,
        ]);

    $this->assertModelExists($consultation);
    $this->assertDatabaseCount('diagnoses', 2);

    $this->actingAs($user)
        ->withSession(['branch_id' => $branch->id, 'room_id' => testRoom($branch, 'consultation')->id])
        ->get(route('visits.consultations.show', $visit))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('currentConsultation.chief_complaint', 'Fever for two days')
            ->where('canOrderTests', true));
});

it('requires a chief complaint and leaves the triage queue unchanged on validation failure', function () {
    $facility = Facility::factory()->create();
    $branch = Branch::factory()->create(['facility_id' => $facility->id]);
    $queueEntry = triagedConsultationQueueEntry($facility, $branch);
    $visit = Visit::withoutGlobalScopes()->findOrFail($queueEntry->visit_id);
    $user = consultationTestUser($facility);

    $this->actingAs($user)
        ->withSession(['branch_id' => $branch->id, 'room_id' => testRoom($branch, 'consultation')->id])
        ->from(route('visits.consultations.show', $visit))
        ->post(route('visits.consultations.store', $visit), [
            'chief_complaint' => '',
        ])
        ->assertRedirect(route('visits.consultations.show', $visit))
        ->assertSessionHasErrors([
            'chief_complaint' => 'The chief complaint field is required.',
        ]);

    $this->assertDatabaseCount('consultations', 0);
    $this->assertDatabaseCount('diagnoses', 0);
    $this->assertDatabaseHas('queue_entries', [
        'id' => $queueEntry->id,
        'status' => 'triaged',
    ]);
});

it('forbids users without consultation permissions and hides another facility visit', function () {
    $facility = Facility::factory()->create();
    $branch = Branch::factory()->create(['facility_id' => $facility->id]);
    $queueEntry = triagedConsultationQueueEntry($facility, $branch);
    $visit = Visit::withoutGlobalScopes()->findOrFail($queueEntry->visit_id);
    $user = consultationTestUser($facility, []);

    $this->actingAs($user)
        ->withSession(['branch_id' => $branch->id, 'room_id' => testRoom($branch, 'consultation')->id])
        ->get(route('consultations.index'))
        ->assertForbidden();

    $otherFacility = Facility::factory()->create();
    $otherBranch = Branch::factory()->create(['facility_id' => $otherFacility->id]);
    $otherQueueEntry = triagedConsultationQueueEntry($otherFacility, $otherBranch);
    $otherVisit = Visit::withoutGlobalScopes()->findOrFail($otherQueueEntry->visit_id);
    $permittedUser = consultationTestUser($facility);

    $this->actingAs($permittedUser)
        ->withSession(['branch_id' => $otherBranch->id])
        ->get(route('visits.consultations.show', $otherVisit))
        ->assertNotFound();

    $this->assertDatabaseCount('consultations', 0);
});
