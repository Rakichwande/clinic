<?php

use App\Models\Branch;
use App\Models\User;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $branch = Branch::factory()->create(['facility_id' => $user->facility_id]);
    $response = $this->actingAs($user)->withSession(['branch_id' => $branch->id])->get(route('dashboard'));
    $response->assertOk();
});
