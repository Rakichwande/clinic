<?php

use Illuminate\Support\Facades\Schema;

it('creates unique indexes for composite foreign key parent tables', function () {
    $parentTables = [
        'branches',
        'roles',
        'patients',
        'payers',
        'services',
        'visits',
        'charges',
        'consultations',
        'orders',
        'products',
        'batches',
        'prescriptions',
        'test_components',
        'invoices',
        'exchange_rates',
        'cash_shifts',
    ];

    foreach ($parentTables as $table) {
        expect(Schema::hasIndex($table, ['facility_id', 'id'], 'unique'))->toBeTrue();
    }
});
