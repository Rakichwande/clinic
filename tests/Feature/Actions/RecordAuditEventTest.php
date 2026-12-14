<?php

use App\Actions\Audit\RecordAuditEvent;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;

it('records explicit events under the actor facility and scopes audit records', function () {
    $actor = User::factory()->create();
    $otherFacilityUser = User::factory()->create();
    $subject = User::factory()->create([
        'facility_id' => $actor->facility_id,
        'role_id' => $actor->role_id,
    ]);
    $request = Request::create('/audit', 'POST', server: [
        'REMOTE_ADDR' => '192.0.2.10',
        'HTTP_USER_AGENT' => 'Pest test client',
    ]);

    $this->actingAs($actor);

    $auditLog = app(RecordAuditEvent::class)->handle(
        $actor,
        'users.updated',
        $request,
        $subject,
        ['changed_fields' => ['name']],
    );

    $this->assertModelExists($auditLog);
    $this->assertDatabaseHas('audit_logs', [
        'id' => $auditLog->id,
        'facility_id' => $actor->facility_id,
        'user_id' => $actor->id,
        'event' => 'users.updated',
        'subject_id' => $subject->id,
        'ip_address' => '192.0.2.10',
        'user_agent' => 'Pest test client',
    ]);

    $this->actingAs($otherFacilityUser);

    expect(AuditLog::query()->exists())->toBeFalse();
});

it('refuses to audit a subject from another facility', function () {
    $actor = User::factory()->create();
    $otherFacilitySubject = User::factory()->create();

    expect(fn () => app(RecordAuditEvent::class)->handle(
        $actor,
        'users.updated',
        Request::create('/audit', 'POST'),
        $otherFacilitySubject,
    ))->toThrow(AuthorizationException::class);

    $this->assertDatabaseCount('audit_logs', 0);
});
