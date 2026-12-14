<?php

use App\Models\Branch;
use App\Models\Facility;
use App\Models\Role;
use App\Models\User;

test('login screen can be rendered', function () {
    $response = $this->get(route('login'));

    $response->assertOk();
});

test('users authenticate within the selected facility and branch', function () {
    $facility = Facility::factory()->create(['code' => 'FAC-001']);
    $branch = Branch::factory()->create([
        'facility_id' => $facility->id,
        'code' => 'BR-001',
    ]);
    $role = Role::factory()->create(['facility_id' => $facility->id]);
    $user = User::factory()->create([
        'facility_id' => $facility->id,
        'role_id' => $role->id,
        'username' => 'nurse.one',
    ]);

    $otherFacility = Facility::factory()->create(['code' => 'FAC-002']);
    $otherRole = Role::factory()->create(['facility_id' => $otherFacility->id]);
    User::factory()->create([
        'facility_id' => $otherFacility->id,
        'role_id' => $otherRole->id,
        'username' => 'nurse.one',
    ]);

    $response = $this->post(route('login.store'), [
        'facility_code' => 'FAC-001',
        'branch_code' => 'BR-001',
        'username' => 'nurse.one',
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('dashboard', absolute: false));
    $response->assertSessionHas('facility_id', $facility->id);
    $response->assertSessionHas('branch_id', $branch->id);
    $this->assertDatabaseHas('audit_logs', [
        'facility_id' => $facility->id,
        'user_id' => $user->id,
        'event' => 'auth.login',
    ]);
});

test('users cannot authenticate with a branch from another facility', function () {
    $facility = Facility::factory()->create(['code' => 'FAC-001']);
    $role = Role::factory()->create(['facility_id' => $facility->id]);
    User::factory()->create([
        'facility_id' => $facility->id,
        'role_id' => $role->id,
        'username' => 'nurse.one',
    ]);

    $otherFacility = Facility::factory()->create(['code' => 'FAC-002']);
    Branch::factory()->create([
        'facility_id' => $otherFacility->id,
        'code' => 'BR-002',
    ]);

    $response = $this->post(route('login.store'), [
        'facility_code' => 'FAC-001',
        'branch_code' => 'BR-002',
        'username' => 'nurse.one',
        'password' => 'password',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors('username');
    $this->assertDatabaseMissing('audit_logs', [
        'user_id' => User::query()->where('username', 'inactive.user')->value('id'),
        'event' => 'auth.login',
    ]);
});

test('inactive users cannot authenticate', function () {
    $facility = Facility::factory()->create(['code' => 'FAC-001']);
    Branch::factory()->create([
        'facility_id' => $facility->id,
        'code' => 'BR-001',
    ]);
    $role = Role::factory()->create(['facility_id' => $facility->id]);
    User::factory()->create([
        'facility_id' => $facility->id,
        'role_id' => $role->id,
        'username' => 'inactive.user',
        'is_active' => false,
    ]);

    $response = $this->post(route('login.store'), [
        'facility_code' => 'FAC-001',
        'branch_code' => 'BR-001',
        'username' => 'inactive.user',
        'password' => 'password',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors('username');
});

test('login requires a facility and branch', function () {
    $response = $this->post(route('login.store'), [
        'username' => 'nurse.one',
        'password' => 'password',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors(['facility_code', 'branch_code']);
});

test('two factor and passkey login endpoints are unavailable', function () {
    $this->get('/two-factor-challenge')->assertNotFound();
    $this->get('/passkeys/login/options')->assertNotFound();
});

test('users are rate limited after repeated failed login attempts', function () {
    $credentials = [
        'facility_code' => 'UNKNOWN',
        'branch_code' => 'UNKNOWN',
        'username' => 'failed.login',
        'password' => 'wrong-password',
    ];

    foreach (range(1, 5) as $attempt) {
        $this->post(route('login.store'), $credentials)
            ->assertSessionHasErrors('username');
    }

    $this->post(route('login.store'), $credentials)->assertTooManyRequests();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $response->assertRedirect(route('home'));

    $this->assertGuest();
});
