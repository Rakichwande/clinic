<?php

namespace Database\Seeders;

use App\Actions\Consultations\RecordConsultation;
use App\Actions\Pharmacy\ReceiveStock;
use App\Actions\Queue\MoveToRoom;
use App\Actions\Queue\SendToQueue;
use App\Actions\Triage\RecordVitals;
use App\Actions\Visits\AddChargeToVisit;
use App\Actions\Visits\StartVisit;
use App\Models\Batch;
use App\Models\Branch;
use App\Models\Consultation;
use App\Models\Diagnosis;
use App\Models\Facility;
use App\Models\Patient;
use App\Models\Payer;
use App\Models\Price;
use App\Models\Product;
use App\Models\QueueEntry;
use App\Models\Room;
use App\Models\Service;
use App\Models\TestComponent;
use App\Models\User;
use App\Models\Visit;
use App\Models\Vital;
use Illuminate\Database\Seeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class InteractiveDemoSeeder extends Seeder
{
    private const DEMO_DATABASE_PATTERN = '/(?:^|[_-])(?:demo|test)(?:[_-]|$)/i';

    public function __construct(
        private StartVisit $startVisit,
        private AddChargeToVisit $addChargeToVisit,
        private SendToQueue $sendToQueue,
        private ReceiveStock $receiveStock,
        private RecordVitals $recordVitals,
        private MoveToRoom $moveToRoom,
        private RecordConsultation $recordConsultation,
    ) {}

    public function run(): void
    {
        $this->ensureDemoDatabase();

        DB::transaction(function (): void {
            $this->call(PhaseOneDemoSeeder::class);

            $facility = Facility::query()
                ->where('code', 'DEMO-SS-01')
                ->firstOrFail();
            $branch = Branch::withoutGlobalScopes()
                ->where('facility_id', $facility->id)
                ->where('code', 'MAIN')
                ->firstOrFail();
            $actor = User::query()
                ->where('facility_id', $facility->id)
                ->where('username', 'demo.admin')
                ->firstOrFail();

            Auth::login($actor);

            try {
                $this->seedDemoRecords($facility, $branch, $actor);
            } finally {
                Auth::logout();
            }
        });
    }

    private function ensureDemoDatabase(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException(
                'Interactive demo data can only be seeded in local or testing environments.',
            );
        }

        $connection = (string) config('database.default');
        $database = config("database.connections.{$connection}.database");
        $connectionUrl = config("database.connections.{$connection}.url");
        $driver = config("database.connections.{$connection}.driver");
        $host = config("database.connections.{$connection}.host");

        if (is_string($connectionUrl) && $connectionUrl !== '') {
            $parsedUrl = parse_url($connectionUrl);
            $databasePath = is_array($parsedUrl) ? ($parsedUrl['path'] ?? null) : null;
            $database = is_string($databasePath) ? ltrim($databasePath, '/') : null;

            if (is_array($parsedUrl)) {
                $host = $parsedUrl['host'] ?? $host;
            }
        }

        if (
            in_array($driver, ['mysql', 'mariadb'], true)
            && ! in_array(strtolower((string) $host), ['127.0.0.1', 'localhost', '::1'], true)
        ) {
            throw new RuntimeException('Interactive demo data can only be seeded into a local database server.');
        }

        $isTestingInMemory = app()->environment('testing') && $database === ':memory:';
        $isLocalClinicDatabase = app()->environment('local')
            && in_array($driver, ['mysql', 'mariadb', 'sqlite'], true)
            && is_string($database)
            && strcasecmp($database, 'clinic') === 0;

        // SQLite is configured with a file path, so the name check above never matches it.
        $isLocalDefaultSqlite = app()->environment('local')
            && $driver === 'sqlite'
            && $database === database_path('database.sqlite');

        if (
            ! $isTestingInMemory
            && ! $isLocalDefaultSqlite
            && ! $isLocalClinicDatabase
            && (! is_string($database) || preg_match(self::DEMO_DATABASE_PATTERN, $database) !== 1)
        ) {
            throw new RuntimeException(
                'Use a separate database named with "demo" or "test", for example clinic_demo.',
            );
        }
    }

    private function seedDemoRecords(Facility $facility, Branch $branch, User $actor): void
    {
        $cashPayer = $this->seedPayer($facility, 'DEMO-CASH', 'Walk-in cash', 'cash');
        $sponsorPayer = $this->seedPayer($facility, 'DEMO-SPONSOR', 'Community Health Programme', 'sponsor');
        $consultationService = $this->seedService(
            $facility,
            'DEMO-CONSULT',
            'Outpatient consultation',
            'consultation',
        );
        $laboratoryService = $this->seedService(
            $facility,
            'DEMO-LAB',
            'Malaria rapid diagnostic test (RDT)',
            'laboratory',
        );

        $this->seedPrice($facility, $consultationService, null, '15000.00');
        $this->seedPrice($facility, $consultationService, $sponsorPayer, '15000.00');
        $this->seedPrice($facility, $laboratoryService, null, '8000.00');
        $this->seedPrice($facility, $laboratoryService, $sponsorPayer, '8000.00');

        TestComponent::withoutGlobalScopes()->updateOrCreate(
            [
                'facility_id' => $facility->id,
                'service_id' => $laboratoryService->id,
            ],
            [
                'name' => 'Malaria antigen result',
                'unit' => null,
                'reference_range' => 'Negative',
                'sort_order' => 1,
                'is_active' => true,
            ],
        );

        $request = Request::create('/interactive-demo-seeder', 'POST');

        $this->seedQueueCase(
            $actor,
            $branch,
            $cashPayer,
            $consultationService,
            $request,
            'DEMO-0001',
            [
                'name' => 'Ajak Nyandeng',
                'sex' => 'female',
                'date_of_birth' => today()->subYears(28)->subMonth()->toDateString(),
                'age_years' => 28,
                'address' => 'Munuki, Juba',
            ],
            false,
        );
        $this->seedQueueCase(
            $actor,
            $branch,
            $sponsorPayer,
            $consultationService,
            $request,
            'DEMO-0002',
            [
                'name' => 'Deng Bol',
                'sex' => 'male',
                'date_of_birth' => today()->subYears(43)->subMonth()->toDateString(),
                'age_years' => 43,
                'address' => 'Kator, Juba',
            ],
            false,
        );
        $this->seedQueueCase(
            $actor,
            $branch,
            $cashPayer,
            $consultationService,
            $request,
            'DEMO-0003',
            [
                'name' => 'James Wani',
                'sex' => 'male',
                'date_of_birth' => today()->subYears(34)->subMonth()->toDateString(),
                'age_years' => 34,
                'address' => 'Gudele, Juba',
            ],
            true,
        );

        $this->seedTriageWalkthrough($branch, $actor, $cashPayer, $sponsorPayer, $consultationService);
        $this->seedPharmacyStock($facility, $actor, $request);
    }

    private function seedPayer(
        Facility $facility,
        string $code,
        string $name,
        string $type,
    ): Payer {
        return Payer::withoutGlobalScopes()->updateOrCreate(
            ['facility_id' => $facility->id, 'code' => $code],
            ['name' => $name, 'type' => $type, 'is_active' => true],
        );
    }

    private function seedService(
        Facility $facility,
        string $code,
        string $name,
        string $category,
    ): Service {
        return Service::withoutGlobalScopes()->updateOrCreate(
            ['facility_id' => $facility->id, 'code' => $code],
            ['name' => $name, 'category' => $category, 'is_active' => true],
        );
    }

    private function seedPrice(Facility $facility, Service $service, ?Payer $payer, string $amount): void
    {
        $priceQuery = Price::withoutGlobalScopes()
            ->where('facility_id', $facility->id)
            ->where('service_id', $service->id)
            ->where('currency', 'SSP')
            ->whereDate('effective_from', '2020-01-01');

        if ($payer === null) {
            $priceQuery->whereNull('payer_id');
        } else {
            $priceQuery->where('payer_id', $payer->id);
        }

        $price = $priceQuery->first();

        if ($price === null) {
            $price = Price::withoutGlobalScopes()->create([
                'facility_id' => $facility->id,
                'service_id' => $service->id,
                'payer_id' => $payer?->id,
                'currency' => 'SSP',
                'amount' => $amount,
                'effective_from' => '2020-01-01',
            ]);
        }

        $price->update(['amount' => $amount, 'effective_to' => null]);
    }

    /**
     * @param  array{name: string, sex: string, date_of_birth: string, age_years: int, address: string}  $patientData
     */
    private function seedQueueCase(
        User $actor,
        Branch $branch,
        Payer $payer,
        Service $consultationService,
        Request $request,
        string $patientNumber,
        array $patientData,
        bool $isEmergency,
    ): void {
        $patient = Patient::withoutGlobalScopes()->updateOrCreate(
            [
                'facility_id' => $actor->facility_id,
                'patient_number' => $patientNumber,
            ],
            [
                'branch_id' => $branch->id,
                ...$patientData,
                'national_id' => null,
                'age_estimated' => false,
                'phone' => null,
            ],
        );

        $visit = Visit::withoutGlobalScopes()
            ->where('facility_id', $actor->facility_id)
            ->where('patient_id', $patient->id)
            ->orderBy('started_at')
            ->first();

        if ($visit !== null) {
            return;
        }

        $visit = $this->startVisit->handle(
            $actor,
            $patient,
            $branch->id,
            ['payer_id' => $payer->id, 'emergency' => $isEmergency],
            $request,
        );

        $this->addChargeToVisit->handle(
            $actor,
            $visit,
            $consultationService->id,
            $request,
        );

        $this->sendToQueue->handle($actor, $visit, $branch->id, $request);
    }

    /**
     * Made-up patients placed at each step of triage, so each screen has something to show.
     * A patient who already has an open visit is left where you moved them.
     */
    private function seedTriageWalkthrough(
        Branch $branch,
        User $admin,
        Payer $cash,
        Payer $sponsor,
        Service $consultationService,
    ): void {
        $nurse = $this->demoUser($admin, 'demo.nurse');
        $doctor = $this->demoUser($admin, 'demo.doctor');

        // number, surname, other names, sex, age, town, payer, emergency, stage, minutes in room
        $cases = [
            ['DEMO-0004', 'Akol', 'Mary Achol', 'female', 27, 'Munuki', $sponsor, false, 'waiting', 25],
            ['DEMO-0005', 'Lado', 'Peter Juma', 'male', 52, 'Kator', $cash, false, 'vitals', 18],
            ['DEMO-0006', 'Keji', 'Grace Poni', 'female', 6, 'Gudele', $cash, false, 'room1', 12],
            ['DEMO-0007', 'Majok', 'Simon Kuol', 'male', 61, 'Juba Town', $sponsor, true, 'room1', 4],
            ['DEMO-0008', 'Ayen', 'Rebecca Adut', 'female', 34, 'Munuki', $cash, false, 'room2', 9],
            ['DEMO-0009', 'Taban', 'John Lomoro', 'male', 40, 'Kator', $sponsor, false, 'consulted', 30],
        ];

        foreach ($cases as [$number, $surname, $otherNames, $sex, $age, $town, $payer, $emergency, $stage, $minutes]) {
            $patient = Patient::withoutGlobalScopes()->updateOrCreate(
                ['facility_id' => $admin->facility_id, 'patient_number' => $number],
                [
                    'branch_id' => $branch->id,
                    'name' => "{$otherNames} {$surname}",
                    'surname' => $surname,
                    'other_names' => $otherNames,
                    'sex' => $sex,
                    'date_of_birth' => today()->subYears($age)->subMonth()->toDateString(),
                    'age_years' => $age,
                    'age_estimated' => false,
                    'phone' => '0000000'.substr($number, -3),
                    'address' => "{$town}, Juba",
                    'town' => $town,
                    'nationality' => 'South Sudanese',
                    'occupation' => $age < 18 ? 'Pupil' : 'Trader',
                    'next_of_kin_name' => "Demo relative of {$surname}",
                    'next_of_kin_phone' => '0000000000',
                    'next_of_kin_relationship' => $age < 18 ? 'Parent' : 'Sibling',
                ],
            );

            if ($number === 'DEMO-0004') {
                $this->seedPastVisit($branch, $patient, $nurse, $doctor, $payer);
            }

            $hasOpenVisit = Visit::withoutGlobalScopes()
                ->where('facility_id', $admin->facility_id)
                ->where('patient_id', $patient->id)
                ->where('status', 'open')
                ->exists();

            if ($hasOpenVisit) {
                continue;
            }

            $request = $this->demoRequest();
            $visit = $this->startVisit->handle(
                $admin,
                $patient,
                $branch->id,
                ['payer_id' => $payer->id, 'emergency' => $emergency],
                $request,
            );
            $this->addChargeToVisit->handle($admin, $visit, $consultationService->id, $request);
            $this->sendToQueue->handle($admin, $visit, $branch->id, $request);

            if ($stage !== 'waiting') {
                $this->walkThrough($branch, $visit, $nurse, $doctor, $stage);
            }

            QueueEntry::withoutGlobalScopes()
                ->where('facility_id', $admin->facility_id)
                ->where('visit_id', $visit->id)
                ->update([
                    'queued_at' => now()->subMinutes($minutes + 5),
                    'arrived_at' => now()->subMinutes($minutes),
                ]);
        }
    }

    private function walkThrough(Branch $branch, Visit $visit, User $nurse, User $doctor, string $stage): void
    {
        $triage = $this->demoRequest($this->room($branch, 'Triage'));

        $this->recordVitals->handle($nurse, $visit, $branch->id, [
            'temperature_c' => 36.8,
            'pulse_rate' => 82,
            'respiratory_rate' => 18,
            'systolic_bp' => 120,
            'diastolic_bp' => 80,
            'oxygen_saturation' => 98,
            'weight_kg' => 65,
            'height_cm' => 168,
            'notes' => 'Made-up demo reading.',
        ], $triage);

        if ($stage === 'vitals') {
            return;
        }

        $room = $this->room($branch, $stage === 'room2' ? 'Consultation Room 2' : 'Consultation Room 1');
        $this->moveToRoom->handle($nurse, $visit, $branch->id, $room->id, $triage);

        if ($stage === 'consulted') {
            $this->recordConsultation->handle($doctor, $visit, $branch->id, [
                'chief_complaint' => 'Headache and fever for two days (demo).',
                'history' => 'Made-up demo history.',
                'diagnoses' => [['diagnosis' => 'Suspected malaria (demo)', 'type' => 'provisional']],
            ], $this->demoRequest($room));
        }
    }

    /** An earlier, closed visit so that history screens are not empty. */
    private function seedPastVisit(Branch $branch, Patient $patient, User $nurse, User $doctor, Payer $payer): void
    {
        $hasPastVisit = Visit::withoutGlobalScopes()
            ->where('facility_id', $patient->facility_id)
            ->where('patient_id', $patient->id)
            ->where('status', 'closed')
            ->exists();

        if ($hasPastVisit) {
            return;
        }

        $date = now()->subMonths(3);
        $keys = [
            'facility_id' => $patient->facility_id,
            'branch_id' => $branch->id,
            'patient_id' => $patient->id,
        ];

        $visit = Visit::create([
            ...$keys,
            'payer_id' => $payer->id,
            'status' => 'closed',
            'emergency' => false,
            'started_at' => $date,
            'closed_at' => $date->addHours(2),
            'closed_reason' => 'Demo visit completed.',
        ]);

        Vital::create([
            ...$keys,
            'visit_id' => $visit->id,
            'recorded_by' => $nurse->id,
            'age_years' => $patient->age_years,
            'temperature_c' => 37.1,
            'systolic_bp' => 118,
            'diastolic_bp' => 76,
            'weight_kg' => 63,
            'height_cm' => 165,
            'abnormal_flags' => [],
            'recorded_at' => $date,
        ]);

        $consultation = Consultation::create([
            ...$keys,
            'visit_id' => $visit->id,
            'clinician_id' => $doctor->id,
            'chief_complaint' => 'Cough (demo).',
            'plan' => 'Rest and fluids (demo).',
            'recorded_at' => $date,
        ]);

        Diagnosis::create([
            'facility_id' => $patient->facility_id,
            'visit_id' => $visit->id,
            'consultation_id' => $consultation->id,
            'diagnosis' => 'Common cold (demo)',
            'type' => 'confirmed',
            'recorded_at' => $date,
        ]);
    }

    private function demoUser(User $admin, string $username): User
    {
        return User::query()
            ->where('facility_id', $admin->facility_id)
            ->where('username', $username)
            ->firstOrFail();
    }

    private function room(Branch $branch, string $name): Room
    {
        return Room::withoutGlobalScopes()
            ->where('facility_id', $branch->facility_id)
            ->where('branch_id', $branch->id)
            ->where('name', $name)
            ->firstOrFail();
    }

    /** The triage and consultation actions read the signed-in room from the session. */
    private function demoRequest(?Room $room = null): Request
    {
        $request = Request::create('/interactive-demo-seeder', 'POST');
        $session = app('session')->driver('array');
        $session->put('room_id', $room?->id);
        $request->setLaravelSession($session);

        return $request;
    }

    private function seedPharmacyStock(Facility $facility, User $actor, Request $request): void
    {
        $product = Product::withoutGlobalScopes()
            ->where('facility_id', $facility->id)
            ->whereIn('code', ['DEMO-PARA-500', 'DEMO-TRAINING-SUPPLY'])
            ->first();
        $productAttributes = [
            'code' => 'DEMO-PARA-500',
            'name' => 'Paracetamol 500 mg tablets',
            'generic_name' => 'Paracetamol',
            'dosage_form' => 'tablet',
            'strength' => '500 mg',
            'unit' => 'tablet',
            'reorder_level' => '50.000',
            'is_active' => true,
        ];

        if ($product === null) {
            $product = Product::withoutGlobalScopes()->create([
                'facility_id' => $facility->id,
                ...$productAttributes,
            ]);
        } else {
            $product->update($productAttributes);
        }

        foreach ([
            [
                'batch_number' => 'DEMO-EXPIRED',
                'expiry_date' => today()->subDays(30)->toDateString(),
                'quantity' => '2',
            ],
            [
                'batch_number' => 'DEMO-EXPIRING',
                'expiry_date' => today()->addDays(14)->toDateString(),
                'quantity' => '3',
            ],
        ] as $batchData) {
            $batchExists = Batch::withoutGlobalScopes()
                ->where('facility_id', $facility->id)
                ->where('product_id', $product->id)
                ->where('batch_number', $batchData['batch_number'])
                ->exists();

            if ($batchExists) {
                continue;
            }

            $this->receiveStock->handle(
                $actor,
                [
                    'product_id' => $product->id,
                    ...$batchData,
                    'reason' => 'Demo opening stock for pharmacy expiry monitoring.',
                ],
                $request,
            );
        }
    }
}
