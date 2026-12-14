<?php

use App\Models\Facility;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

function userManagementAdmin(Facility $facility): User
{
    $role = Role::factory()->create([
        'facility_id' => $facility->id,
        'permissions' => ['users.view', 'users.create', 'users.update', 'users.reset_password'],
    ]);

    return User::factory()->create([
        'facility_id' => $facility->id,
        'role_id' => $role->id,
    ]);
}

it('lists and creates users within the actor facility', function () {
    $facility = Facility::factory()->create();
    $admin = userManagementAdmin($facility);
    $role = Role::factory()->create([
        'facility_id' => $facility->id,
        'permissions' => ['patients.view'],
    ]);

    $this->actingAs($admin)
        ->get(route('users.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('users/index')
            ->has('users', 1));

    $this->actingAs($admin)
        ->post(route('users.store'), [
            'name' => 'New Nurse',
            'username' => 'nurse.new',
            'email' => 'nurse@example.com',
            'role_id' => $role->id,
            'password' => 'password',
            'password_confirmation' => 'password',
            'is_active' => true,
        ])
        ->assertRedirect(route('users.index'));

    $created = User::query()
        ->where('facility_id', $facility->id)
        ->where('username', 'nurse.new')
        ->firstOrFail();

    expect($created->name)->toBe('New Nurse')
        ->and(Hash::check('password', $created->password))->toBeTrue();

    $this->assertDatabaseHas('audit_logs', [
        'facility_id' => $facility->id,
        'user_id' => $admin->id,
        'event' => 'users.created',
        'subject_id' => $created->id,
    ]);
});

it('denies user management without the view permission', function () {
    $facility = Facility::factory()->create();
    $role = Role::factory()->create([
        'facility_id' => $facility->id,
        'permissions' => [],
    ]);
    $user = User::factory()->create([
        'facility_id' => $facility->id,
        'role_id' => $role->id,
    ]);

    $this->actingAs($user)
        ->get(route('users.index'))
        ->assertForbidden();
});

it('rejects a role from another facility', function () {
    $facility = Facility::factory()->create();
    $admin = userManagementAdmin($facility);
    $otherFacility = Facility::factory()->create();
    $otherRole = Role::factory()->create([
        'facility_id' => $otherFacility->id,
        'permissions' => ['patients.view'],
    ]);

    $this->actingAs($admin)
        ->from(route('users.index'))
        ->post(route('users.store'), [
            'name' => 'Cross Tenant User',
            'username' => 'cross.tenant',
            'role_id' => $otherRole->id,
            'password' => 'password',
            'password_confirmation' => 'password',
            'is_active' => true,
        ])
        ->assertSessionHasErrors('role_id');

    $this->assertDatabaseMissing('users', ['username' => 'cross.tenant']);
});

it('updates a facility user and records an audit event', function () {
    $facility = Facility::factory()->create();
    $admin = userManagementAdmin($facility);
    $role = Role::factory()->create(['facility_id' => $facility->id]);
    $user = User::factory()->create([
        'facility_id' => $facility->id,
        'role_id' => $role->id,
    ]);

    $this->actingAs($admin)
        ->patch(route('users.update', $user), [
            'name' => 'Updated Name',
            'username' => 'updated.user',
            'email' => 'updated@example.com',
            'role_id' => $role->id,
            'is_active' => false,
        ])
        ->assertRedirect(route('users.index'));

    expect($user->fresh())
        ->name->toBe('Updated Name')
        ->username->toBe('updated.user')
        ->is_active->toBeFalse();

    $this->assertDatabaseHas('audit_logs', [
        'facility_id' => $facility->id,
        'user_id' => $admin->id,
        'event' => 'users.updated',
        'subject_id' => $user->id,
    ]);
});

it('resets a facility user password', function () {
    $facility = Facility::factory()->create();
    $admin = userManagementAdmin($facility);
    $user = User::factory()->create(['facility_id' => $facility->id]);

    $this->actingAs($admin)
        ->post(route('users.password.reset', $user), [
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])
        ->assertRedirect(route('users.edit', $user));

    expect(Hash::check('new-password', $user->fresh()->password))->toBeTrue();

    $this->assertDatabaseHas('audit_logs', [
        'facility_id' => $facility->id,
        'user_id' => $admin->id,
        'event' => 'users.password_reset',
        'subject_id' => $user->id,
    ]);
});

it('does not resolve a user from another facility', function () {
    $facility = Facility::factory()->create();
    $admin = userManagementAdmin($facility);
    $otherFacility = Facility::factory()->create();
    $otherUser = User::factory()->create(['facility_id' => $otherFacility->id]);

    $this->actingAs($admin)
        ->get(route('users.edit', $otherUser))
        ->assertNotFound();
});
