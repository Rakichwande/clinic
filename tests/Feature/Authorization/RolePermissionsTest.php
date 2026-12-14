<?php

use App\Models\Facility;
use App\Models\Role;
use App\Models\User;

it('allows only permissions assigned to the user role', function () {
    $facility = Facility::factory()->create();
    $role = Role::factory()->create([
        'facility_id' => $facility->id,
        'permissions' => ['patients.view'],
    ]);
    $user = User::factory()->create([
        'facility_id' => $facility->id,
        'role_id' => $role->id,
    ]);

    $this->actingAs($user);

    expect($user->can('patients.view'))->toBeTrue()
        ->and($user->can('patients.dispense'))->toBeFalse();
});

it('denies permissions to inactive users even when their role grants them', function () {
    $facility = Facility::factory()->create();
    $role = Role::factory()->create([
        'facility_id' => $facility->id,
        'permissions' => ['patients.view'],
    ]);
    $user = User::factory()->create([
        'facility_id' => $facility->id,
        'role_id' => $role->id,
        'is_active' => false,
    ]);

    $this->actingAs($user);

    expect($user->can('patients.view'))->toBeFalse();
});

it('does not grant a permission for a record owned by another facility', function () {
    $facility = Facility::factory()->create();
    $role = Role::factory()->create([
        'facility_id' => $facility->id,
        'permissions' => ['users.view'],
    ]);
    $user = User::factory()->create([
        'facility_id' => $facility->id,
        'role_id' => $role->id,
    ]);
    $otherFacilityUser = User::factory()->create();

    $this->actingAs($user);

    expect($user->can('users.view', $otherFacilityUser))->toBeFalse();
});
