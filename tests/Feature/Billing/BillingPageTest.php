<?php

use App\Models\Branch;
use App\Models\Charge;
use App\Models\Facility;
use App\Models\Patient;
use App\Models\Role;
use App\Models\Room;
use App\Models\Service;
use App\Models\User;
use App\Models\Visit;

it('renders pending visits with their unbilled charges', function () {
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
    $charge = Charge::factory()->create([
        'facility_id' => $facility->id,
        'visit_id' => $visit->id,
        'service_id' => $service->id,
    ]);
    $role = Role::factory()->create([
        'facility_id' => $facility->id,
        'permissions' => ['billing.view'],
    ]);
    $user = User::factory()->create([
        'facility_id' => $facility->id,
        'role_id' => $role->id,
    ]);

    // One cashier room, so the user is signed in to it automatically.
    Room::withoutGlobalScopes()->create([
        'facility_id' => $facility->id, 'branch_id' => $branch->id,
        'name' => 'Cashier', 'type' => 'billing', 'is_active' => true,
    ]);

    $this->actingAs($user)
        ->withSession(['branch_id' => $branch->id])
        ->get(route('billing.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('billing/index')
            ->has('pendingVisits.data', 1)
            ->where('pendingVisits.data.0.id', $visit->id)
            ->where('pendingVisits.data.0.charge_groups.0.charges.0.id', $charge->id));
});
