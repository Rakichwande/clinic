<?php

use App\Models\Batch;
use App\Models\Branch;
use App\Models\Facility;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\Price;
use App\Models\Product;
use App\Models\QueueEntry;
use App\Models\Role;
use App\Models\Service;
use App\Models\User;
use App\Models\Visit;

function prescriptionTestUser(
    Facility $facility,
    array $permissions = ['consultations.view', 'prescriptions.create'],
): User {
    $role = Role::factory()->create([
        'facility_id' => $facility->id,
        'permissions' => $permissions,
    ]);

    return User::factory()->create([
        'facility_id' => $facility->id,
        'role_id' => $role->id,
    ]);
}

function consultedPrescriptionQueueEntry(
    Facility $facility,
    Branch $branch,
    string $status = 'consulted',
): QueueEntry {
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

function priceMedicine(Product $product, string $amount = '50.00'): void
{
    $service = Service::factory()->create(['facility_id' => $product->facility_id]);
    Price::factory()->create([
        'facility_id' => $product->facility_id, 'service_id' => $service->id,
        'payer_id' => null, 'amount' => $amount, 'currency' => 'SSP',
        'effective_from' => null, 'effective_to' => null,
    ]);
    $product->update(['service_id' => $service->id]);
}

function prescriptionInput(array $overrides = []): array
{
    return array_merge([
        'source' => 'stock',
        'dose' => '1 tablet',
        'route' => 'oral',
        'frequency' => 'Twice daily',
        'duration' => '5 days',
        'quantity' => '10.000',
    ], $overrides);
}

it('records a prescription from an active medicine with enough unexpired stock', function () {
    $facility = Facility::factory()->create();
    $branch = Branch::factory()->create(['facility_id' => $facility->id]);
    $queueEntry = consultedPrescriptionQueueEntry($facility, $branch);
    $visit = Visit::withoutGlobalScopes()->findOrFail($queueEntry->visit_id);
    $product = Product::factory()->create([
        'facility_id' => $facility->id,
        'name' => 'Clinic medicine',
    ]);
    $firstBatch = Batch::factory()->create([
        'facility_id' => $facility->id,
        'product_id' => $product->id,
        'expiry_date' => today()->addMonths(6)->toDateString(),
        'quantity_on_hand' => '7.500',
    ]);
    $secondBatch = Batch::factory()->create([
        'facility_id' => $facility->id,
        'product_id' => $product->id,
        'expiry_date' => today()->addMonths(9)->toDateString(),
        'quantity_on_hand' => '5.000',
    ]);
    $user = prescriptionTestUser($facility);
    priceMedicine($product);

    $this->actingAs($user)
        ->withSession(['branch_id' => $branch->id, 'room_id' => testRoom($branch, 'consultation')->id])
        ->post(route('visits.prescriptions.store', $visit), prescriptionInput([
            'product_id' => $product->id,
            'quantity' => '10.000',
        ]))
        ->assertRedirect(route('visits.consultations.show', $visit));

    $prescription = Prescription::withoutGlobalScopes()
        ->where('visit_id', $visit->id)
        ->firstOrFail();
    $firstBatch->refresh();
    $secondBatch->refresh();

    expect($prescription->facility_id)->toBe($facility->id)
        ->and($prescription->branch_id)->toBe($branch->id)
        ->and($prescription->patient_id)->toBe($visit->patient_id)
        ->and($prescription->prescriber_id)->toBe($user->id)
        ->and($prescription->product_id)->toBe($product->id)
        ->and($prescription->external_name)->toBeNull()
        ->and($prescription->quantity)->toBe('10.000')
        ->and($prescription->status)->toBe('prescribed')
        ->and($firstBatch->quantity_on_hand)->toBe('7.500')
        ->and($secondBatch->quantity_on_hand)->toBe('5.000');

    $this->assertDatabaseHas('audit_logs', [
        'facility_id' => $facility->id,
        'user_id' => $user->id,
        'event' => 'prescriptions.created',
        'subject_id' => $prescription->id,
    ]);
    $this->assertDatabaseHas('charges', [
        'charge_source_type' => 'prescription', 'charge_source_id' => $prescription->id,
        'quantity' => 10, 'total_amount' => '500.00', 'status' => 'pending',
    ]);
});

it('records an external prescription without stock or a charge and provides a print view', function () {
    $facility = Facility::factory()->create(['name' => 'Clinic South Sudan']);
    $branch = Branch::factory()->create(['facility_id' => $facility->id]);
    $queueEntry = consultedPrescriptionQueueEntry($facility, $branch);
    $visit = Visit::withoutGlobalScopes()->findOrFail($queueEntry->visit_id);
    $user = prescriptionTestUser($facility);

    $this->actingAs($user)
        ->withSession(['branch_id' => $branch->id, 'room_id' => testRoom($branch, 'consultation')->id])
        ->post(route('visits.prescriptions.store', $visit), prescriptionInput([
            'source' => 'external',
            'external_name' => 'Medicine unavailable at clinic',
        ]))
        ->assertRedirect(route('visits.consultations.show', $visit));

    $prescription = Prescription::withoutGlobalScopes()
        ->where('visit_id', $visit->id)
        ->firstOrFail();

    expect($prescription->product_id)->toBeNull()
        ->and($prescription->external_name)->toBe('Medicine unavailable at clinic');

    $this->assertDatabaseCount('charges', 0);

    $this->actingAs($user)
        ->withSession(['branch_id' => $branch->id, 'room_id' => testRoom($branch, 'consultation')->id])
        ->get(route('visits.prescriptions.print', [
            'visit' => $visit->id,
            'prescription' => $prescription->id,
        ]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('prescriptions/print')
            ->where('facilityName', 'Clinic South Sudan')
            ->where('patient.name', $visit->patient->name)
            ->where('prescription.medicine_name', 'Medicine unavailable at clinic'));
});

it('rejects inactive, expired, or insufficient facility stock', function () {
    $facility = Facility::factory()->create();
    $branch = Branch::factory()->create(['facility_id' => $facility->id]);
    $queueEntry = consultedPrescriptionQueueEntry($facility, $branch);
    $visit = Visit::withoutGlobalScopes()->findOrFail($queueEntry->visit_id);
    $expiredProduct = Product::factory()->create(['facility_id' => $facility->id]);
    Batch::factory()->create([
        'facility_id' => $facility->id,
        'product_id' => $expiredProduct->id,
        'expiry_date' => today()->subDay()->toDateString(),
        'quantity_on_hand' => '20.000',
    ]);
    $insufficientProduct = Product::factory()->create(['facility_id' => $facility->id]);
    Batch::factory()->create([
        'facility_id' => $facility->id,
        'product_id' => $insufficientProduct->id,
        'expiry_date' => today()->addMonth()->toDateString(),
        'quantity_on_hand' => '2.000',
    ]);
    $inactiveProduct = Product::factory()->create([
        'facility_id' => $facility->id,
        'is_active' => false,
    ]);
    Batch::factory()->create([
        'facility_id' => $facility->id,
        'product_id' => $inactiveProduct->id,
        'expiry_date' => today()->addMonth()->toDateString(),
        'quantity_on_hand' => '20.000',
    ]);
    $user = prescriptionTestUser($facility);

    foreach ([$expiredProduct, $insufficientProduct] as $unavailableProduct) {
        $this->actingAs($user)
            ->withSession(['branch_id' => $branch->id, 'room_id' => testRoom($branch, 'consultation')->id])
            ->from(route('visits.consultations.show', $visit))
            ->post(route('visits.prescriptions.store', $visit), prescriptionInput([
                'product_id' => $unavailableProduct->id,
                'quantity' => '5.000',
            ]))
            ->assertRedirect(route('visits.consultations.show', $visit))
            ->assertSessionHasErrors([
                'product_id' => 'The selected medicine does not have enough in-stock, unexpired quantity.',
            ]);
    }

    $this->actingAs($user)
        ->withSession(['branch_id' => $branch->id, 'room_id' => testRoom($branch, 'consultation')->id])
        ->from(route('visits.consultations.show', $visit))
        ->post(route('visits.prescriptions.store', $visit), prescriptionInput([
            'product_id' => $inactiveProduct->id,
        ]))
        ->assertRedirect(route('visits.consultations.show', $visit))
        ->assertSessionHasErrors('product_id');

    $this->assertDatabaseCount('prescriptions', 0);
});

it('rejects prescriptions before consultation and after a visit is closed', function () {
    $facility = Facility::factory()->create();
    $branch = Branch::factory()->create(['facility_id' => $facility->id]);
    $queueEntry = consultedPrescriptionQueueEntry($facility, $branch, 'triaged');
    $visit = Visit::withoutGlobalScopes()->findOrFail($queueEntry->visit_id);
    $user = prescriptionTestUser($facility);
    $externalInput = prescriptionInput([
        'source' => 'external',
        'external_name' => 'Medicine unavailable at clinic',
    ]);

    $this->actingAs($user)
        ->withSession(['branch_id' => $branch->id, 'room_id' => testRoom($branch, 'consultation')->id])
        ->post(route('visits.prescriptions.store', $visit), $externalInput)
        ->assertSessionHasErrors([
            'visit' => 'A prescription can only be added after a consultation.',
        ]);

    $queueEntry->update(['status' => 'consulted']);
    $visit->update([
        'status' => 'closed',
        'closed_at' => now(),
    ]);

    $this->actingAs($user)
        ->withSession(['branch_id' => $branch->id, 'room_id' => testRoom($branch, 'consultation')->id])
        ->post(route('visits.prescriptions.store', $visit), $externalInput)
        ->assertSessionHasErrors([
            'visit' => 'A prescription can only be added to an open visit.',
        ]);

    $this->assertDatabaseCount('prescriptions', 0);
});

it('requires prescription permission and hides products belonging to another facility', function () {
    $facility = Facility::factory()->create();
    $branch = Branch::factory()->create(['facility_id' => $facility->id]);
    $queueEntry = consultedPrescriptionQueueEntry($facility, $branch);
    $visit = Visit::withoutGlobalScopes()->findOrFail($queueEntry->visit_id);
    $otherFacility = Facility::factory()->create();
    $otherProduct = Product::factory()->create(['facility_id' => $otherFacility->id]);
    $user = prescriptionTestUser($facility, ['consultations.view']);

    $this->actingAs($user)
        ->withSession(['branch_id' => $branch->id, 'room_id' => testRoom($branch, 'consultation')->id])
        ->post(route('visits.prescriptions.store', $visit), prescriptionInput([
            'product_id' => $otherProduct->id,
        ]))
        ->assertForbidden();

    $user = prescriptionTestUser($facility);
    $this->actingAs($user)
        ->withSession(['branch_id' => $branch->id, 'room_id' => testRoom($branch, 'consultation')->id])
        ->from(route('visits.consultations.show', $visit))
        ->post(route('visits.prescriptions.store', $visit), prescriptionInput([
            'product_id' => $otherProduct->id,
        ]))
        ->assertRedirect(route('visits.consultations.show', $visit))
        ->assertSessionHasErrors('product_id');

    $this->assertDatabaseCount('prescriptions', 0);
});

it('shows the prescriber what is in stock and never counts expired stock', function () {
    $facility = Facility::factory()->create();
    $branch = Branch::factory()->create(['facility_id' => $facility->id]);
    $queueEntry = consultedPrescriptionQueueEntry($facility, $branch);
    $visit = Visit::withoutGlobalScopes()->findOrFail($queueEntry->visit_id);
    $availableProduct = Product::factory()->create([
        'facility_id' => $facility->id,
        'name' => 'Available medicine',
    ]);
    Batch::factory()->create([
        'facility_id' => $facility->id,
        'product_id' => $availableProduct->id,
        'expiry_date' => today()->addMonth()->toDateString(),
        'quantity_on_hand' => '3.500',
    ]);
    $expiredProduct = Product::factory()->create([
        'facility_id' => $facility->id,
        'name' => 'Expired medicine',
    ]);
    Batch::factory()->create([
        'facility_id' => $facility->id,
        'product_id' => $expiredProduct->id,
        'expiry_date' => today()->subDay()->toDateString(),
        'quantity_on_hand' => '10.000',
    ]);
    $user = prescriptionTestUser($facility);

    $this->actingAs($user)
        ->withSession(['branch_id' => $branch->id, 'room_id' => testRoom($branch, 'consultation')->id])
        ->get(route('visits.consultations.show', $visit))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('canPrescribe', true)
            ->has('availableProducts', 2)
            ->where('availableProducts.0.id', $availableProduct->id)
            ->where('availableProducts.0.available_quantity', '3.5')
            ->where('availableProducts.1.available_quantity', '0'));
});
