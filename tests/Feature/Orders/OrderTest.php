<?php

use App\Models\Branch;
use App\Models\Charge;
use App\Models\Facility;
use App\Models\Order;
use App\Models\Patient;
use App\Models\Price;
use App\Models\QueueEntry;
use App\Models\Role;
use App\Models\Service;
use App\Models\User;
use App\Models\Visit;

function orderFlowUser(Facility $facility, array $permissions = ['consultations.view', 'orders.create']): User
{
    $role = Role::factory()->create([
        'facility_id' => $facility->id,
        'permissions' => $permissions,
    ]);

    return User::factory()->create([
        'facility_id' => $facility->id,
        'role_id' => $role->id,
    ]);
}

function consultedOrderQueueEntry(Facility $facility, Branch $branch, string $status = 'consulted'): QueueEntry
{
    $patient = Patient::factory()->create([
        'facility_id' => $facility->id,
        'branch_id' => $branch->id,
    ]);
    $visit = Visit::factory()->create([
        'facility_id' => $facility->id,
        'branch_id' => $branch->id,
        'patient_id' => $patient->id,
    ]);

    return QueueEntry::factory()->create([
        'facility_id' => $facility->id,
        'room_id' => testRoom($branch, 'consultation')->id,
        'branch_id' => $branch->id,
        'visit_id' => $visit->id,
        'patient_id' => $patient->id,
        'status' => $status,
    ]);
}

it('creates a laboratory order, its pending charge, and audit events together', function () {
    $facility = Facility::factory()->create();
    $branch = Branch::factory()->create(['facility_id' => $facility->id]);
    $queueEntry = consultedOrderQueueEntry($facility, $branch);
    $visit = Visit::withoutGlobalScopes()->findOrFail($queueEntry->visit_id);
    $service = Service::factory()->create([
        'facility_id' => $facility->id,
        'category' => 'laboratory',
        'name' => 'Malaria rapid test',
    ]);
    Price::factory()->create([
        'facility_id' => $facility->id,
        'service_id' => $service->id,
        'amount' => '125.75',
    ]);
    $user = orderFlowUser($facility);

    $this->actingAs($user)
        ->withSession(['branch_id' => $branch->id, 'room_id' => testRoom($branch, 'consultation')->id])
        ->post(route('visits.orders.store', $visit), [
            'service_id' => $service->id,
            'clinical_notes' => 'Fever for two days.',
        ])
        ->assertRedirect(route('visits.consultations.show', $visit));

    $order = Order::withoutGlobalScopes()
        ->where('visit_id', $visit->id)
        ->firstOrFail();
    $charge = Charge::withoutGlobalScopes()
        ->where('charge_source_type', 'test_order')
        ->where('charge_source_id', $order->id)
        ->firstOrFail();

    expect($order->facility_id)->toBe($facility->id)
        ->and($order->branch_id)->toBe($branch->id)
        ->and($order->patient_id)->toBe($visit->patient_id)
        ->and($order->service_id)->toBe($service->id)
        ->and($order->ordered_by)->toBe($user->id)
        ->and($order->status)->toBe('ordered')
        ->and($order->clinical_notes)->toBe('Fever for two days.')
        ->and($charge->visit_id)->toBe($visit->id)
        ->and($charge->service_id)->toBe($service->id)
        ->and($charge->quantity)->toBe(1)
        ->and($charge->unit_price)->toBe('125.75')
        ->and($charge->total_amount)->toBe('125.75')
        ->and($charge->status)->toBe('pending');

    $this->assertDatabaseHas('audit_logs', [
        'facility_id' => $facility->id,
        'user_id' => $user->id,
        'event' => 'orders.test_ordered',
        'subject_id' => $order->id,
    ]);
    $this->assertDatabaseHas('audit_logs', [
        'facility_id' => $facility->id,
        'user_id' => $user->id,
        'event' => 'charges.added',
        'subject_id' => $charge->id,
    ]);
});

it('rolls back the order and charge when no current service price exists', function () {
    $facility = Facility::factory()->create();
    $branch = Branch::factory()->create(['facility_id' => $facility->id]);
    $queueEntry = consultedOrderQueueEntry($facility, $branch);
    $visit = Visit::withoutGlobalScopes()->findOrFail($queueEntry->visit_id);
    $service = Service::factory()->create([
        'facility_id' => $facility->id,
        'category' => 'laboratory',
    ]);
    $user = orderFlowUser($facility);

    $this->actingAs($user)
        ->withSession(['branch_id' => $branch->id, 'room_id' => testRoom($branch, 'consultation')->id])
        ->post(route('visits.orders.store', $visit), [
            'service_id' => $service->id,
        ])
        ->assertSessionHasErrors([
            'service_id' => 'No current price is configured for this service and payer.',
        ]);

    $this->assertDatabaseCount('orders', 0);
    $this->assertDatabaseCount('charges', 0);
    $this->assertDatabaseCount('audit_logs', 0);
});

it('requires an open visit that has completed consultation before ordering tests', function () {
    $facility = Facility::factory()->create();
    $branch = Branch::factory()->create(['facility_id' => $facility->id]);
    $queueEntry = consultedOrderQueueEntry($facility, $branch, 'triaged');
    $visit = Visit::withoutGlobalScopes()->findOrFail($queueEntry->visit_id);
    $service = Service::factory()->create([
        'facility_id' => $facility->id,
        'category' => 'laboratory',
    ]);
    Price::factory()->create([
        'facility_id' => $facility->id,
        'service_id' => $service->id,
    ]);
    $user = orderFlowUser($facility);

    $this->actingAs($user)
        ->withSession(['branch_id' => $branch->id, 'room_id' => testRoom($branch, 'consultation')->id])
        ->post(route('visits.orders.store', $visit), [
            'service_id' => $service->id,
        ])
        ->assertSessionHasErrors([
            'visit' => 'Tests can only be ordered after a consultation.',
        ]);

    $this->assertDatabaseCount('orders', 0);
    $this->assertDatabaseCount('charges', 0);

    $queueEntry->update(['status' => 'consulted']);
    $visit->update([
        'status' => 'closed',
        'closed_at' => now(),
    ]);

    $this->actingAs($user)
        ->withSession(['branch_id' => $branch->id, 'room_id' => testRoom($branch, 'consultation')->id])
        ->post(route('visits.orders.store', $visit), [
            'service_id' => $service->id,
        ])
        ->assertSessionHasErrors([
            'visit' => 'A test can only be ordered during an open visit.',
        ]);

    $this->assertDatabaseCount('orders', 0);
    $this->assertDatabaseCount('charges', 0);
});

it('forbids users without order permission and rejects services outside the facility or laboratory category', function () {
    $facility = Facility::factory()->create();
    $branch = Branch::factory()->create(['facility_id' => $facility->id]);
    $queueEntry = consultedOrderQueueEntry($facility, $branch);
    $visit = Visit::withoutGlobalScopes()->findOrFail($queueEntry->visit_id);
    $service = Service::factory()->create([
        'facility_id' => $facility->id,
        'category' => 'laboratory',
    ]);

    $this->actingAs(orderFlowUser($facility, ['consultations.view']))
        ->withSession(['branch_id' => $branch->id, 'room_id' => testRoom($branch, 'consultation')->id])
        ->post(route('visits.orders.store', $visit), [
            'service_id' => $service->id,
        ])
        ->assertForbidden();

    $user = orderFlowUser($facility);
    $consultationService = Service::factory()->create([
        'facility_id' => $facility->id,
        'category' => 'consultation',
    ]);
    $otherFacility = Facility::factory()->create();
    $otherService = Service::factory()->create([
        'facility_id' => $otherFacility->id,
        'category' => 'laboratory',
    ]);
    $inactiveService = Service::factory()->create([
        'facility_id' => $facility->id,
        'category' => 'laboratory',
        'is_active' => false,
    ]);

    foreach ([$consultationService, $otherService, $inactiveService] as $invalidService) {
        $this->actingAs($user)
            ->withSession(['branch_id' => $branch->id, 'room_id' => testRoom($branch, 'consultation')->id])
            ->from(route('visits.consultations.show', $visit))
            ->post(route('visits.orders.store', $visit), [
                'service_id' => $invalidService->id,
            ])
            ->assertRedirect(route('visits.consultations.show', $visit))
            ->assertSessionHasErrors('service_id');
    }

    $this->assertDatabaseCount('orders', 0);
    $this->assertDatabaseCount('charges', 0);
});

it('shows laboratory services for an authorized doctor after consultation', function () {
    $facility = Facility::factory()->create();
    $branch = Branch::factory()->create(['facility_id' => $facility->id]);
    $queueEntry = consultedOrderQueueEntry($facility, $branch);
    $visit = Visit::withoutGlobalScopes()->findOrFail($queueEntry->visit_id);
    $service = Service::factory()->create([
        'facility_id' => $facility->id,
        'category' => 'laboratory',
        'name' => 'Malaria rapid test',
    ]);
    $user = orderFlowUser($facility);

    $this->actingAs($user)
        ->withSession(['branch_id' => $branch->id, 'room_id' => testRoom($branch, 'consultation')->id])
        ->get(route('visits.consultations.show', $visit))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('canOrderTests', true)
            ->where('laboratoryServices.0.id', $service->id)
            ->where('laboratoryServices.0.name', 'Malaria rapid test'));
});
