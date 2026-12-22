<?php

use App\Models\Batch;
use App\Models\Charge;
use App\Models\Patient;
use App\Models\Payer;
use App\Models\Price;
use App\Models\QueueEntry;
use App\Models\Service;
use App\Models\StockMovement;
use App\Models\Visit;
use Database\Seeders\InteractiveDemoSeeder;

it('creates reusable demo workflow records in a disposable local database', function () {
    app(InteractiveDemoSeeder::class)->run();

    $this->assertDatabaseCount('patients', 3);
    $this->assertDatabaseCount('visits', 3);
    $this->assertDatabaseCount('queue_entries', 3);
    $this->assertDatabaseCount('charges', 3);
    $this->assertDatabaseCount('payers', 2);
    $this->assertDatabaseCount('services', 2);
    $this->assertDatabaseCount('prices', 4);
    $this->assertDatabaseCount('test_components', 1);
    $this->assertDatabaseCount('stock_movements', 2);
    $this->assertDatabaseHas('patients', [
        'patient_number' => 'DEMO-0001',
        'name' => 'DEMO ONLY - Routine queue patient',
    ]);
    $this->assertDatabaseHas('queue_entries', [
        'status' => 'waiting',
        'emergency' => true,
    ]);

    app(InteractiveDemoSeeder::class)->run();

    expect(Patient::withoutGlobalScopes()->count())->toBe(3)
        ->and(Visit::withoutGlobalScopes()->count())->toBe(3)
        ->and(QueueEntry::withoutGlobalScopes()->count())->toBe(3)
        ->and(Charge::withoutGlobalScopes()->count())->toBe(3)
        ->and(Payer::withoutGlobalScopes()->count())->toBe(2)
        ->and(Service::withoutGlobalScopes()->count())->toBe(2)
        ->and(Price::withoutGlobalScopes()->count())->toBe(4)
        ->and(Batch::withoutGlobalScopes()->count())->toBe(2)
        ->and(StockMovement::withoutGlobalScopes()->count())->toBe(2);
});

it('refuses to seed in production even when the database name looks safe', function () {
    $this->app['env'] = 'production';
    config(['database.connections.sqlite.database' => 'clinic_demo']);

    expect(fn () => app(InteractiveDemoSeeder::class)->run())
        ->toThrow(RuntimeException::class, 'only be seeded in local or testing');
});

it('refuses to seed a local database without a demo or test name', function () {
    $this->app['env'] = 'local';
    config([
        'database.default' => 'sqlite',
        'database.connections.sqlite.database' => 'clinic.sqlite',
    ]);

    expect(fn () => app(InteractiveDemoSeeder::class)->run())
        ->toThrow(RuntimeException::class, 'Use a separate database');
});

it('allows local SQLite seeding in the clinic database', function () {
    $this->app['env'] = 'local';
    config([
        'database.default' => 'sqlite',
        'database.connections.sqlite.database' => 'clinic',
        'database.connections.sqlite.driver' => 'sqlite',
    ]);

    $seeder = app(InteractiveDemoSeeder::class);
    $ensureDemoDatabase = new ReflectionMethod($seeder, 'ensureDemoDatabase');
    expect($ensureDemoDatabase->invoke($seeder))->toBeNull();
});

it('allows local MySQL seeding in the clinic database', function () {
    $this->app['env'] = 'local';
    config([
        'database.default' => 'mysql',
        'database.connections.mysql.driver' => 'mysql',
        'database.connections.mysql.database' => 'clinic',
        'database.connections.mysql.host' => '127.0.0.1',
        'database.connections.mysql.url' => null,
    ]);

    $seeder = app(InteractiveDemoSeeder::class);
    $ensureDemoDatabase = new ReflectionMethod($seeder, 'ensureDemoDatabase');
    $ensureDemoDatabase->invoke($seeder);
});

it('refuses to seed a demo-named database hosted remotely', function () {
    $this->app['env'] = 'local';
    config([
        'database.connections.sqlite.database' => 'clinic_demo',
        'database.connections.sqlite.driver' => 'mysql',
        'database.connections.sqlite.host' => '192.0.2.10',
    ]);

    expect(fn () => app(InteractiveDemoSeeder::class)->run())
        ->toThrow(RuntimeException::class, 'local database server');
});
