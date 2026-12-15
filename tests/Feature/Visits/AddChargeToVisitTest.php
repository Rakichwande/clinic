<?php

use App\Models\Branch;
use App\Models\Facility;
use App\Models\Patient;
use App\Models\Payer;
use App\Models\Price;
use App\Models\Role;
use App\Models\Service;
use App\Models\User;
use App\Models\Visit;

function chargeTestUser(Facility $facility): User
{
    $role = Role::factory()->create([
        'facility_id' => $facility->id,
        'permissions' => ['charges.create'],
    ]);

    return User::factory()->create([
        'facility_id' => $facility->id,
        'role_id' => $role->id,
    ]);
}

it('adds a payer-specific consultation charge and records an audit event', function () {
    $facility = Facility::factory()->create();
    $branch = Branch::factory()->create(['facility_id' => $facility->id]);
    $patient = Patient::factory()->create([
        'facility_id' => $facility->id,
        'branch_id' => $branch->id,
    ]);
    $payer = Payer::factory()->create(['facility_id' => $facility->id]);
    $service = Service::factory()->create(['facility_id' => $facility->id]);
    Price::factory()->create([
        'facility_id' => $facility->id,
        'service_id' => $service->id,
        'payer_id' => null,
        'amount' => '250.00',
    ]);
    Price::factory()->create([
        'facility_id' => $facility->id,
        'service_id' => $service->id,
        'payer_id' => $payer->id,
        'amount' => '300.50',
    ]);
    $visit = Visit::factory()->create([
        'facility_id' => $facility->id,
        'branch_id' => $branch->id,
        'patient_id' => $patient->id,
        'payer_id' => $payer->id,
    ]);
    $user = chargeTestUser($facility);

    $this->actingAs($user)
        ->post(route('visits.charges.store', $visit), [
            'service_id' => $service->id,
        ])
        ->assertRedirect(route('queue.index'));

    $this->assertDatabaseHas('charges', [
        'facility_id' => $facility->id,
        'visit_id' => $visit->id,
        'service_id' => $service->id,
        'payer_id' => $payer->id,
        'currency' => 'SSP',
        'quantity' => 1,
        'unit_price' => '300.50',
        'total_amount' => '300.50',
        'status' => 'pending',
    ]);
    $this->assertDatabaseHas('audit_logs', [
        'facility_id' => $facility->id,
        'user_id' => $user->id,
        'event' => 'charges.added',
        'subject_id' => $visit->charges()->firstOrFail()->id,
    ]);
});

it('rejects a consultation charge for a closed visit', function () {
    $facility = Facility::factory()->create();
    $branch = Branch::factory()->create(['facility_id' => $facility->id]);
    $patient = Patient::factory()->create([
        'facility_id' => $facility->id,
        'branch_id' => $branch->id,
    ]);
    $visit = Visit::factory()->create([
        'facility_id' => $facility->id,
        'branch_id' => $branch->id,
        'patient_id' => $patient->id,
        'status' => 'closed',
        'closed_at' => now(),
    ]);
    $service = Service::factory()->create(['facility_id' => $facility->id]);
    Price::factory()->create([
        'facility_id' => $facility->id,
        'service_id' => $service->id,
        'amount' => '250.00',
    ]);
    $user = chargeTestUser($facility);

    $this->actingAs($user)
        ->post(route('visits.charges.store', $visit), [
            'service_id' => $service->id,
        ])
        ->assertSessionHasErrors('visit');

    $this->assertDatabaseCount('charges', 0);
});

it('rejects a second consultation charge for the same visit', function () {
    $facility = Facility::factory()->create();
    $branch = Branch::factory()->create(['facility_id' => $facility->id]);
    $patient = Patient::factory()->create([
        'facility_id' => $facility->id,
        'branch_id' => $branch->id,
    ]);
    $visit = Visit::factory()->create([
        'facility_id' => $facility->id,
        'branch_id' => $branch->id,
        'patient_id' => $patient->id,
    ]);
    $service = Service::factory()->create(['facility_id' => $facility->id]);
    Price::factory()->create([
        'facility_id' => $facility->id,
        'service_id' => $service->id,
        'amount' => '250.00',
    ]);
    $user = chargeTestUser($facility);

    $this->actingAs($user)
        ->post(route('visits.charges.store', $visit), [
            'service_id' => $service->id,
        ])
        ->assertRedirect(route('queue.index'));

    $this->actingAs($user)
        ->post(route('visits.charges.store', $visit), [
            'service_id' => $service->id,
        ])
        ->assertSessionHasErrors('service_id');

    $this->assertDatabaseCount('charges', 1);
});

it('does not expose a visit belonging to another facility', function () {
    $facility = Facility::factory()->create();
    $otherFacility = Facility::factory()->create();
    $visit = Visit::factory()->create();
    $service = Service::factory()->create(['facility_id' => $otherFacility->id]);
    $user = chargeTestUser($facility);

    $this->actingAs($user)
        ->post(route('visits.charges.store', $visit), [
            'service_id' => $service->id,
        ])
        ->assertNotFound();

    $this->assertDatabaseCount('charges', 0);
});
