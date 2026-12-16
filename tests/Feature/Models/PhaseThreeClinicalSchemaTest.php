<?php

use Illuminate\Support\Facades\Schema;

it('creates the phase three clinical and pharmacy tables', function () {
    $tables = [
        'vitals',
        'consultations',
        'diagnoses',
        'orders',
        'products',
        'batches',
        'prescriptions',
    ];

    foreach ($tables as $table) {
        expect(Schema::hasTable($table))->toBeTrue();
    }

    expect(Schema::hasColumns('vitals', [
        'facility_id',
        'visit_id',
        'recorded_by',
        'abnormal_flags',
    ]))->toBeTrue()
        ->and(Schema::hasColumns('prescriptions', [
            'facility_id',
            'visit_id',
            'product_id',
            'external_name',
            'prescribed_at',
        ]))->toBeTrue()
        ->and(Schema::hasColumns('batches', [
            'facility_id',
            'product_id',
            'batch_number',
            'expiry_date',
            'quantity_on_hand',
        ]))->toBeTrue();
});
