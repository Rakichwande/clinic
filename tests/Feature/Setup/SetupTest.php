<?php

use App\Models\Price;
use App\Models\Product;
use App\Models\Room;
use App\Models\Service;
use App\Models\User;

beforeEach(function () {
    $this->artisan('clinic:setup', [
        '--facility' => 'New Clinic', '--facility-code' => 'NEW', '--branch' => 'Main', '--branch-code' => 'MAIN',
        '--admin' => 'First Admin', '--username' => 'first.admin', '--password' => 'long-password',
    ])->assertSuccessful();
    $this->post(route('login.store'), [
        'facility_code' => 'NEW', 'branch_code' => 'MAIN', 'username' => 'first.admin', 'password' => 'long-password',
    ])->assertSessionHasNoErrors();
    $this->branch = session('branch_id');
});

function setupSave(object $test, string $list, array $data, ?string $id = null): object
{
    return $test->post(route('setup.save', array_filter([$list, $id])), $data);
}

it('sets up rooms, a medicine, its price and its stock without seeders', function () {
    setupSave($this, 'rooms', ['branch_id' => $this->branch, 'name' => 'Pharmacy', 'type' => 'pharmacy', 'is_active' => true])->assertSessionHasNoErrors();
    setupSave($this, 'products', [
        'code' => 'AMOX', 'name' => 'Amoxicillin', 'strength' => '500 mg', 'dosage_form' => 'capsule',
        'unit' => 'capsule', 'reorder_level' => 10, 'is_active' => true,
    ])->assertSessionHasNoErrors();
    $product = Product::withoutGlobalScopes()->where('code', 'AMOX')->firstOrFail();

    foreach ([['20.00', now()->toDateString()], ['30.00', now()->addWeek()->toDateString()]] as [$amount, $from]) {
        setupSave($this, 'prices', ['service_id' => $product->service_id, 'currency' => 'SSP', 'amount' => $amount, 'effective_from' => $from])
            ->assertSessionHasNoErrors();
    }

    $this->post(route('setup.stock.receive'), [
        'product_id' => $product->id, 'batch_number' => 'B1', 'expiry_date' => now()->addYear()->toDateString(), 'quantity' => 100,
    ])->assertSessionHasNoErrors();

    expect(Room::withoutGlobalScopes()->count())->toBe(1)
        ->and(Price::withoutGlobalScopes()->orderBy('effective_from')->pluck('amount')->all())->toEqual(['20.00', '30.00'])
        ->and(Price::withoutGlobalScopes()->orderBy('effective_from')->first()->effective_to)->not->toBeNull()
        ->and((float) $product->batches()->withoutGlobalScopes()->value('quantity_on_hand'))->toBe(100.0);
    $this->get(route('setup.index', ['tab' => 'stock']))->assertOk();
});

it('keeps fixed fields fixed and refuses duplicates', function () {
    $data = ['code' => 'CONS', 'name' => 'Consultation', 'category' => 'consultation', 'is_active' => true];
    setupSave($this, 'services', $data)->assertSessionHasNoErrors();
    setupSave($this, 'services', $data)->assertSessionHasErrors('code');
    $id = Service::withoutGlobalScopes()->value('id');
    setupSave($this, 'services', [...$data, 'name' => 'Visit fee', 'category' => 'procedure'], $id)->assertSessionHasNoErrors();

    expect(Service::withoutGlobalScopes()->first())->name->toBe('Visit fee')->category->toBe('consultation');
});

it('is closed to non-administrators', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->withSession(['branch_id' => null])->get(route('setup.index'))->assertForbidden();
});
