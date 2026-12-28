<?php

namespace Database\Seeders;

use App\Actions\Billing\CreateInvoice;
use App\Actions\Billing\TakePayment;
use App\Actions\Consultations\RecordConsultation;
use App\Actions\Laboratory\AddLabTests;
use App\Actions\Laboratory\SendToLab;
use App\Actions\Pharmacy\ReceiveStock;
use App\Actions\Queue\AssignTriageRoom;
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
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\PatientMembership;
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
use Illuminate\Support\Str;
use RuntimeException;

class InteractiveDemoSeeder extends Seeder
{
    private const DEMO_DATABASE_PATTERN = '/(?:^|[_-])(?:demo|test)(?:[_-]|$)/i';

    public function __construct(
        private StartVisit $startVisit,
        private AddChargeToVisit $addChargeToVisit,
        private SendToQueue $sendToQueue,
        private AssignTriageRoom $assignTriageRoom,
        private ReceiveStock $receiveStock,
        private RecordVitals $recordVitals,
        private MoveToRoom $moveToRoom,
        private RecordConsultation $recordConsultation,
        private SendToLab $sendToLab,
        private AddLabTests $addLabTests,
        private CreateInvoice $createInvoice,
        private TakePayment $takePayment,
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
                $this->seedMemberships($facility);
            } finally {
                Auth::logout();
            }
        });
    }

    /** Obviously invented insurance numbers for every demo patient. */
    private function seedMemberships(Facility $facility): void
    {
        $insurers = Payer::withoutGlobalScopes()->where('facility_id', $facility->id)->where('type', 'sponsor')->get();

        foreach (Patient::withoutGlobalScopes()->where('facility_id', $facility->id)->where('patient_number', 'like', 'DEMO-%')->get() as $patient) {
            foreach ($insurers as $insurer) {
                PatientMembership::withoutGlobalScopes()->firstOrCreate(
                    ['facility_id' => $facility->id, 'patient_id' => $patient->id, 'payer_id' => $insurer->id],
                    ['member_number' => 'DEMO-MBR-'.substr($patient->patient_number, -4)],
                );
            }

            foreach (Visit::withoutGlobalScopes()->where('patient_id', $patient->id)->whereIn('payer_id', $insurers->pluck('id'))->whereNull('member_number')->get() as $visit) {
                $visit->update(['member_number' => 'DEMO-MBR-'.substr($patient->patient_number, -4)]);
            }

            foreach (Visit::withoutGlobalScopes()->where('patient_id', $patient->id)->whereNotNull('member_number')->get() as $visit) {
                Invoice::withoutGlobalScopes()->where('visit_id', $visit->id)->whereNotNull('claim_id')->whereNull('member_number')
                    ->update(['member_number' => $visit->member_number]);
            }
        }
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
        $insurerPayer = $this->seedPayer($facility, 'DEMO-INSURER', 'Demo Health Insurance', 'sponsor');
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

        $this->seedPrice($facility, $consultationService, $insurerPayer, '18000.00');
        $this->seedPrice($facility, $laboratoryService, $insurerPayer, '10000.00');
        $this->seedProcedures($facility, [$sponsorPayer, $insurerPayer]);

        $laboratoryService->update(['specimen' => 'Blood']);
        $this->seedLabCatalogue($facility, $sponsorPayer);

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
        $this->seedTriageWalkthrough($branch, $actor, $cashPayer, $sponsorPayer, $consultationService);
        $this->seedLabWalkthrough($branch, $actor, $cashPayer, $sponsorPayer, $consultationService);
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
        $this->seedPharmacyStock($facility, $actor, $request);
        $this->seedNewPatients($branch, $actor);
    }

    /**
     * The two sample tests. Component ranges are copied from the sample screens supplied for this
     * project and prices are placeholders: both need clinic approval before real use.
     */
    private function seedLabCatalogue(Facility $facility, Payer $sponsor): void
    {
        $tests = [
            ['DEMO-LAB-BS', 'BS for Malaria', '5000.00', [
                ['Falciparum', null, null, null],
                ['Ovale', null, null, null],
                ['Malariae', null, null, null],
                ['Vivax', null, null, null],
            ]],
            ['DEMO-LAB-FHG', 'Full Haemogram', '12000.00', [
                ['Mid %', 2, 15, '%'],
                ['MCV', 75, 100, 'fl'],
                ['Hct (6-12 yrs)', 35, 45, '%'],
                ['MCH', 25, 35, 'pg'],
                ['MCHC', 31, 38, 'g/dl'],
                ['RDW-SD', 35, 56, null],
                ['THR', 150, 450, 'M/mm3'],
                ['MPV', 8, 11, 'fl'],
                ['Pct', 0.108, 0.282, '%'],
            ]],
        ];

        foreach ($tests as [$code, $name, $price, $components]) {
            $service = $this->seedService($facility, $code, $name, 'laboratory');
            $service->update(['specimen' => 'Blood']);
            $this->seedPrice($facility, $service, null, $price);
            $this->seedPrice($facility, $service, $sponsor, $price);

            foreach ($components as $order => [$component, $low, $high, $unit]) {
                TestComponent::withoutGlobalScopes()->updateOrCreate(
                    ['facility_id' => $facility->id, 'service_id' => $service->id, 'name' => $component],
                    [
                        'unit' => $unit,
                        'lower_limit' => $low,
                        'upper_limit' => $high,
                        'sort_order' => $order + 1,
                        'is_active' => true,
                    ],
                );
            }
        }
    }

    /**
     * Two more patients, already sent to the lab by the doctor: one insured (waiting at the lab
     * for sample collection) and one cash payer (waiting at the cashier).
     */
    private function seedLabWalkthrough(
        Branch $branch,
        User $admin,
        Payer $cash,
        Payer $sponsor,
        Service $consultationService,
    ): void {
        $nurse = $this->demoUser($admin, 'demo.nurse');
        $doctor = $this->demoUser($admin, 'demo.doctor');

        $cases = [
            ['DEMO-0010', 'Atem', 'Sarah Nyibol', 'female', 23, 'Gudele', $sponsor, ['DEMO-LAB-BS', 'DEMO-LAB-FHG']],
            ['DEMO-0011', 'Lokosang', 'David Pitia', 'male', 31, 'Munuki', $cash, ['DEMO-LAB-BS']],
        ];

        foreach ($cases as [$number, $surname, $otherNames, $sex, $age, $town, $payer, $tests]) {
            $patient = $this->seedDemoPatient($branch, $admin, $number, $surname, $otherNames, $sex, $age, $town);

            // Seed each lab case once, so a finished walkthrough is not restarted.
            if (Visit::withoutGlobalScopes()->where('patient_id', $patient->id)->exists()) {
                continue;
            }

            $request = $this->demoRequest();
            $visit = $this->startVisit->handle($admin, $patient, $branch->id, ['payer_id' => $payer->id, 'emergency' => false], $request);
            $this->addChargeToVisit->handle($admin, $visit, $consultationService->id, $request);
            $this->sendToQueue->handle($admin, $visit, $branch->id, $request);
            $this->walkThrough($branch, $visit, $nurse, $doctor, 'consulted', $number);

            $serviceIds = Service::withoutGlobalScopes()
                ->where('facility_id', $admin->facility_id)
                ->whereIn('code', $tests)
                ->pluck('id')
                ->all();

            $doctorRequest = $this->demoRequest($this->room($branch, 'Consultation Room 1'));
            $this->sendToLab->handle($doctor, $visit, $branch->id, $doctorRequest);
            $this->addLabTests->handle($admin, $visit, $branch->id, $serviceIds, $request);
        }
    }

    private function seedDemoPatient(
        Branch $branch,
        User $admin,
        string $number,
        string $surname,
        string $otherNames,
        string $sex,
        int $age,
        string $town,
    ): Patient {
        return Patient::withoutGlobalScopes()->updateOrCreate(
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

        // Only emergencies go straight into a room; everyone else waits on the queue.
        $this->sendToQueue->handle($actor, $visit, $branch->id, $request, $isEmergency ? $this->room($branch, 'Triage Room 1')->id : null);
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
            ['DEMO-0006', 'Keji', 'Grace Poni', 'female', 6, 'Gudele', $cash, false, 'room1', 12],
            ['DEMO-0007', 'Majok', 'Simon Kuol', 'male', 61, 'Juba Town', $sponsor, true, 'room1', 4],
            ['DEMO-0008', 'Ayen', 'Rebecca Adut', 'female', 34, 'Munuki', $cash, false, 'room2', 9],
            ['DEMO-0009', 'Taban', 'John Lomoro', 'male', 40, 'Kator', $sponsor, false, 'consulted', 30],
            ['DEMO-0005', 'Lado', 'Peter Juma', 'male', 52, 'Kator', $cash, false, 'vitals', 18],
            ['DEMO-0004', 'Akol', 'Mary Achol', 'female', 27, 'Munuki', $sponsor, false, 'waiting', 25],
        ];

        foreach ($cases as [$number, $surname, $otherNames, $sex, $age, $town, $payer, $emergency, $stage, $minutes]) {
            $patient = $this->seedDemoPatient($branch, $admin, $number, $surname, $otherNames, $sex, $age, $town);

            if ($number === 'DEMO-0004') {
                $this->seedPastVisit($branch, $patient, $nurse, $doctor, $payer);
            }

            $hasOpenVisit = Visit::withoutGlobalScopes()
                ->where('facility_id', $admin->facility_id)
                ->where('patient_id', $patient->id)
                ->where('status', 'open')
                ->exists();

            if ($hasOpenVisit) {
                $this->fillTriageDetails($patient, $number);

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
            $this->sendToQueue->handle($admin, $visit, $branch->id, $request, $emergency ? $this->freeTriageRoom($branch)?->id : null);

            $this->walkThrough($branch, $visit, $nurse, $doctor, $stage, $number);

            QueueEntry::withoutGlobalScopes()
                ->where('facility_id', $admin->facility_id)
                ->where('visit_id', $visit->id)
                ->update([
                    'queued_at' => now()->subMinutes($minutes + 5),
                    'arrived_at' => now()->subMinutes($minutes),
                ]);
        }
    }

    private const STAYS_IN = ['DEMO-0004' => 'Triage Room 1', 'DEMO-0005' => 'Triage Room 3'];

    /** Made-up readings per patient: temp, pulse, RR, systolic, diastolic, SpO2, weight, height, pain, note. */
    private const TRIAGE = [
        'DEMO-0005' => [37.2, 88, 18, 148, 94, 97, 82, 174, 2, 'Dizziness and headache since morning (demo).'],
        'DEMO-0006' => [38.6, 118, 26, 98, 62, 97, 20, 115, 4, 'Fever and poor appetite for two days (demo).'],
        'DEMO-0007' => [37.8, 108, 24, 160, 100, 91, 70, 170, 7, 'Chest pain and shortness of breath (demo).'],
        'DEMO-0008' => [36.9, 76, 16, 116, 74, 99, 61, 163, 3, 'Lower back pain for one week (demo).'],
        'DEMO-0009' => [38.9, 104, 20, 122, 78, 97, 74, 178, 5, 'Fever, chills and joint pain (demo).'],
        'DEMO-0010' => [38.4, 98, 20, 108, 70, 98, 55, 160, 4, 'Fever and headache for three days (demo).'],
        'DEMO-0011' => [37.9, 92, 18, 124, 82, 98, 68, 172, 3, 'Body weakness and chills (demo).'],
    ];

    private function walkThrough(Branch $branch, Visit $visit, User $nurse, User $doctor, string $stage, string $number): void
    {
        $this->payConsultation($branch, $visit);

        if (! $this->sendToTriage($branch, $visit, $number)) {
            return;
        }

        if ($stage === 'waiting') {
            return;
        }

        $triage = $this->demoRequest();
        [$temperature, $pulse, $respiratory, $systolic, $diastolic, $saturation, $weight, $height, $pain, $note] = self::TRIAGE[$number];

        $this->recordVitals->handle($nurse, $visit, $branch->id, [
            'temperature_c' => $temperature,
            'pulse_rate' => $pulse,
            'respiratory_rate' => $respiratory,
            'systolic_bp' => $systolic,
            'diastolic_bp' => $diastolic,
            'oxygen_saturation' => $saturation,
            'weight_kg' => $weight,
            'height_cm' => $height,
            'pain_score' => $pain,
            'notes' => $note,
        ], $triage);

        if ($stage === 'vitals') {
            return;
        }

        $room = $this->room($branch, $stage === 'room2' ? 'Consultation Room 2' : 'Consultation Room 1');
        $this->moveToRoom->handle($nurse, $visit, $branch->id, $room->id, $triage);

        if ($stage === 'consulted') {
            $this->recordConsultation->handle($doctor, $visit, $branch->id, [
                'chief_complaint' => $note,
                'history' => 'Made-up demo history.',
                'diagnoses' => [['diagnosis' => 'Suspected malaria (demo)', 'type' => 'provisional']],
            ], $this->demoRequest($room));
        }
    }

    /** Sends a patient from the queue into a free triage room, as the queue screen does. */
    private function sendToTriage(Branch $branch, Visit $visit, string $number): bool
    {
        $current = QueueEntry::withoutGlobalScopes()->where('visit_id', $visit->id)->value('room_id');

        // Emergencies are already in a room.
        if (Room::withoutGlobalScopes()->whereKey($current)->value('type') === 'triage') {
            return true;
        }

        // The two who stay in triage have set rooms, leaving Triage Room 2 free to try.
        $room = $this->freeTriageRoom($branch, self::STAYS_IN[$number] ?? null);

        if ($room === null) {
            return false;
        }

        $this->assignTriageRoom->handle(Auth::user(), $visit, $branch->id, $room->id, $this->demoRequest(), 'Demo data.');

        return true;
    }

    /** An active triage room with nobody in it, if any: the preferred one, else the first by name. */
    private function freeTriageRoom(Branch $branch, ?string $preferred = null): ?Room
    {
        return Room::withoutGlobalScopes()
            ->where('branch_id', $branch->id)
            ->where('type', 'triage')
            ->where('is_active', true)
            ->whereNotIn('id', QueueEntry::withoutGlobalScopes()
                ->whereIn('status', ['waiting', 'triaged'])
                ->whereNotNull('room_id')
                ->select('room_id'))
            ->orderByRaw('name = ? desc', [$preferred])
            ->orderBy('name')
            ->first();
    }

    /** Settles a cash patient's consultation fee so they are released to triage. */
    private function payConsultation(Branch $branch, Visit $visit): void
    {
        $waiting = QueueEntry::withoutGlobalScopes()
            ->where('visit_id', $visit->id)
            ->where('status', 'awaiting_payment')
            ->exists();

        if (! $waiting) {
            return;
        }

        $cashier = User::query()
            ->where('facility_id', $branch->facility_id)
            ->where('username', 'demo.cashier')
            ->firstOrFail();
        $this->createInvoice->handle($cashier, $visit, 'SSP', $this->demoRequest(), null, 'DEMO-CLAIM-'.substr($visit->id, -6));
        $invoice = Invoice::withoutGlobalScopes()->where('visit_id', $visit->id)->latest('issued_at')->firstOrFail();

        // Mobile money, so the demo does not depend on an open cash shift.
        $this->takePayment->handle($cashier, $invoice, [
            'method' => 'mobile_money',
            'currency' => 'SSP',
            'amount' => (string) $invoice->total_amount,
            'reference' => 'DEMO-'.$invoice->invoice_number,
            'idempotency_key' => (string) Str::uuid(),
        ], $this->demoRequest());
    }

    /** @param  list<Payer>  $insurers */
    private function seedProcedures(Facility $facility, array $insurers): void
    {
        foreach ([
            ['DEMO-PROC-DRESS', 'Wound dressing', '3000.00'],
            ['DEMO-PROC-INJ', 'Injection', '2000.00'],
            ['DEMO-PROC-NEB', 'Nebulisation', '6000.00'],
        ] as [$code, $name, $amount]) {
            $service = $this->seedService($facility, $code, $name, 'procedure');

            foreach ([null, ...$insurers] as $payer) {
                $this->seedPrice($facility, $service, $payer, $amount);
            }
        }
    }

    /** Registered patients with no visit yet, ready for the receptionist to check in. */
    private function seedNewPatients(Branch $branch, User $admin): void
    {
        foreach ([
            ['DEMO-0020', 'Aluel', 'Martha Abuk', 'female', 29, 'Munuki'],
            ['DEMO-0021', 'Gatwech', 'Daniel Riek', 'male', 45, 'Kator'],
            ['DEMO-0022', 'Poni', 'Esther Kiden', 'female', 8, 'Gudele'],
            ['DEMO-0023', 'Modi', 'Samuel Wani', 'male', 66, 'Juba Town'],
        ] as [$number, $surname, $otherNames, $sex, $age, $town]) {
            $this->seedDemoPatient($branch, $admin, $number, $surname, $otherNames, $sex, $age, $town);
        }
    }

    /** Completes triage rows left thin by an older run of this seeder. */
    private function fillTriageDetails(Patient $patient, string $number): void
    {
        if (! isset(self::TRIAGE[$number])) {
            return;
        }

        [8 => $pain, 9 => $note] = self::TRIAGE[$number];

        Vital::withoutGlobalScopes()
            ->where('facility_id', $patient->facility_id)
            ->where('patient_id', $patient->id)
            ->whereNull('pain_score')
            ->where('notes', 'Made-up demo reading.')
            ->update(['pain_score' => $pain, 'notes' => $note]);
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
        $session->put('branch_id', $room?->branch_id);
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

        $medicine = $this->seedService($facility, 'DEMO-MED-PARA', 'Paracetamol 500 mg tablet', 'medicine');
        $this->seedPrice($facility, $medicine, null, '50.00');
        $product->update(['service_id' => $medicine->id]);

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
