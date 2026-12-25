<?php

use App\Models\Branch;
use App\Models\User;
use App\Models\Visit;
use Database\Seeders\InteractiveDemoSeeder;

beforeEach(fn () => app(InteractiveDemoSeeder::class)->run());

function demoUser(string $username): User
{
    return User::query()->where('username', $username)->firstOrFail();
}

function demoBranch(string $code): Branch
{
    return Branch::withoutGlobalScopes()->where('facility_id', demoUser('demo.admin')->facility_id)->where('code', $code)->firstOrFail();
}

function loginTo(object $test, string $username, string $branch): object
{
    return $test->post(route('login.store'), [
        'facility_code' => demoUser($username)->facility->code, 'branch_code' => $branch,
        'username' => $username, 'password' => '1234',
    ]);
}

it('refuses login to a branch the user is not assigned to', function () {
    loginTo($this, 'demo.nurse', 'EAST')->assertSessionHasErrors('branch_code');
    $this->assertGuest();

    loginTo($this, 'demo.nurse', 'MAIN')->assertSessionHasNoErrors();
    $this->assertAuthenticated();
});

it('ends a session when access is removed and hides records of other branches', function () {
    $visit = Visit::withoutGlobalScopes()->firstOrFail();

    $this->actingAs(demoUser('demo.nurse'))->withSession(['branch_id' => demoBranch('EAST')->id])
        ->get(route('dashboard'))->assertRedirect(route('login'));
    $this->assertGuest();

    session()->flush();
    $this->actingAs(demoUser('demo.admin'))->withSession(['branch_id' => demoBranch('EAST')->id])
        ->get(route('visits.consultations.show', $visit))->assertNotFound();
});

it('lets only an administrator change access, with safeguards', function () {
    $admin = demoUser('demo.admin');
    $nurse = demoUser('demo.nurse');
    $save = fn (User $actor, User $target, bool $all, array $ids) => $this->actingAs($actor)
        ->withSession(['branch_id' => demoBranch('MAIN')->id])
        ->put(route('branch-access.update'), ['users' => [['id' => $target->id, 'all_branches' => $all, 'branch_ids' => $ids]]]);

    $save($nurse, $nurse, true, [])->assertForbidden();
    $save($admin, $nurse, false, [])->assertSessionHasErrors('users');
    $save($admin, $admin, false, [demoBranch('EAST')->id])->assertSessionHasErrors('users');
    $save($admin, $nurse, false, [demoBranch('EAST')->id])->assertSessionHasNoErrors();

    expect($nurse->refresh()->canAccessBranch(demoBranch('EAST')->id))->toBeTrue()
        ->and($nurse->canAccessBranch(demoBranch('MAIN')->id))->toBeFalse();
});
