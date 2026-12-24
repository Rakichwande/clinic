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

beforeEach(fn () => $this->originalConnection = config('database.default'));
afterEach(function () {
    config(['database.default' => $this->originalConnection]);
});

it('creates reusable demo workflow records in a disposable local database', function () {
    app(InteractiveDemoSeeder::class)->run();

    $counts = fn (): array => [
        Patient::withoutGlobalScopes()->count(),
        Visit::withoutGlobalScopes()->count(),
        QueueEntry::withoutGlobalScopes()->count(),
        Charge::withoutGlobalScopes()->count(),
        Payer::withoutGlobalScopes()->count(),
        Service::withoutGlobalScopes()->count(),
        Price::withoutGlobalScopes()->count(),
        Batch::withoutGlobalScopes()->count(),
        StockMovement::withoutGlobalScopes()->count(),
    ];
    $first = $counts();

    $this->assertDatabaseHas('queue_entries', ['status' => 'awaiting_payment']);
    $this->assertDatabaseHas('queue_entries', ['status' => 'waiting', 'emergency' => true]);
    expect(Patient::withoutGlobalScopes()->whereIn('patient_number', ['DEMO-0020', 'DEMO-0021', 'DEMO-0022', 'DEMO-0023'])
        ->whereDoesntHave('visits', fn ($query) => $query->withoutGlobalScopes())->count())->toBe(4);

    app(InteractiveDemoSeeder::class)->run();

    expect($counts())->toBe($first);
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
        'database.default' => 'sqlite',
        'database.connections.sqlite.url' => null,
        'database.connections.sqlite.database' => 'clinic_demo',
        'database.connections.sqlite.driver' => 'mysql',
        'database.connections.sqlite.host' => '192.0.2.10',
    ]);

    expect(fn () => app(InteractiveDemoSeeder::class)->run())
        ->toThrow(RuntimeException::class, 'local database server');
});
