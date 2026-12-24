<?php

use App\Actions\Queue\SendToQueue;
use App\Models\Branch;
use App\Models\Facility;
use App\Models\Patient;
use App\Models\Role;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

function queueTestUser(Facility $facility): User
{
    $role = Role::factory()->create([
        'facility_id' => $facility->id,
        'permissions' => ['queue.send'],
    ]);

    $user = User::factory()->create([
        'facility_id' => $facility->id,
        'role_id' => $role->id,
    ]);
    test()->actingAs($user);

    return $user;
}

it('sends an emergency visit to the queue and records an audit event', function () {
    $facility = Facility::factory()->create();
    $branch = Branch::factory()->create(['facility_id' => $facility->id]);
    testRoom($branch, 'triage');
    testRoom($branch, 'billing');
    $patient = Patient::factory()->create([
        'facility_id' => $facility->id,
        'branch_id' => $branch->id,
    ]);
    $visit = Visit::factory()->create([
        'facility_id' => $facility->id,
        'branch_id' => $branch->id,
        'patient_id' => $patient->id,
        'emergency' => true,
    ]);
    $actor = queueTestUser($facility);
    $request = Request::create('/queue', 'POST');

    $entry = app(SendToQueue::class)->handle($actor, $visit, $branch->id, $request);

    expect($entry->status)->toBe('waiting')
        ->and($entry->emergency)->toBeTrue()
        ->and($entry->patient_id)->toBe($patient->id)
        ->and($entry->visit_id)->toBe($visit->id);

    $this->assertModelExists($entry);
    $this->assertDatabaseHas('audit_logs', [
        'facility_id' => $facility->id,
        'user_id' => $actor->id,
        'event' => 'queue.sent',
        'subject_id' => $entry->id,
    ]);
});

it('rejects sending a closed visit to the queue', function () {
    $facility = Facility::factory()->create();
    $branch = Branch::factory()->create(['facility_id' => $facility->id]);
    testRoom($branch, 'triage');
    testRoom($branch, 'billing');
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
    $actor = queueTestUser($facility);

    try {
        app(SendToQueue::class)->handle(
            $actor,
            $visit,
            $branch->id,
            Request::create('/queue', 'POST'),
        );
        $this->fail('Expected the closed visit to be rejected.');
    } catch (ValidationException $exception) {
        expect($exception->errors()['visit'][0])
            ->toBe('Only open visits can be sent to the queue.');
    }

    $this->assertDatabaseCount('queue_entries', 0);
});

it('rejects sending the same visit to the queue twice', function () {
    $facility = Facility::factory()->create();
    $branch = Branch::factory()->create(['facility_id' => $facility->id]);
    testRoom($branch, 'triage');
    testRoom($branch, 'billing');
    $patient = Patient::factory()->create([
        'facility_id' => $facility->id,
        'branch_id' => $branch->id,
    ]);
    $visit = Visit::factory()->create([
        'facility_id' => $facility->id,
        'branch_id' => $branch->id,
        'patient_id' => $patient->id,
    ]);
    $actor = queueTestUser($facility);
    $request = Request::create('/queue', 'POST');

    app(SendToQueue::class)->handle($actor, $visit, $branch->id, $request);

    try {
        app(SendToQueue::class)->handle($actor, $visit, $branch->id, $request);
        $this->fail('Expected the duplicate queue entry to be rejected.');
    } catch (ValidationException $exception) {
        expect($exception->errors()['visit'][0])
            ->toBe('This visit is already in the queue.');
    }

    $this->assertDatabaseCount('queue_entries', 1);
});

it('does not send a visit or branch belonging to another facility', function () {
    $facility = Facility::factory()->create();
    $otherFacility = Facility::factory()->create();
    $otherBranch = Branch::factory()->create(['facility_id' => $otherFacility->id]);
    $visit = Visit::factory()->create();
    $actor = queueTestUser($facility);

    expect(fn () => app(SendToQueue::class)->handle(
        $actor,
        $visit,
        $otherBranch->id,
        Request::create('/queue', 'POST'),
    ))->toThrow(ModelNotFoundException::class);

    $this->assertDatabaseCount('queue_entries', 0);
});
