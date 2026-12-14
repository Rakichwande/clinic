<?php

use App\Models\Branch;
use App\Models\Facility;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

it('only returns branches and roles owned by the authenticated user facility', function () {
    $currentFacility = Facility::factory()->create();
    $otherFacility = Facility::factory()->create();
    $currentBranch = Branch::factory()->create(['facility_id' => $currentFacility->id]);
    $otherBranch = Branch::factory()->create(['facility_id' => $otherFacility->id]);
    $currentRole = Role::factory()->create(['facility_id' => $currentFacility->id]);
    $otherRole = Role::factory()->create(['facility_id' => $otherFacility->id]);

    $user = new User;
    $user->forceFill(['facility_id' => $currentFacility->id]);
    $this->actingAs($user);

    $branchIds = Branch::query()->pluck('id')->all();
    $roleIds = Role::query()->pluck('id')->all();

    expect($branchIds)->toContain($currentBranch->id)->not->toContain($otherBranch->id);
    expect($roleIds)->toContain($currentRole->id)->not->toContain($otherRole->id);
});

it('returns no facility-owned records when no facility user is authenticated', function () {
    Branch::factory()->create();
    Role::factory()->create();
    Auth::logout();

    expect(Branch::query()->exists())->toBeFalse()
        ->and(Role::query()->exists())->toBeFalse();
});
