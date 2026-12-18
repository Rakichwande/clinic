<?php

namespace Database\Seeders;

use App\Actions\Pharmacy\ReceiveStock;
use App\Actions\Queue\SendToQueue;
use App\Actions\Visits\AddChargeToVisit;
use App\Actions\Visits\StartVisit;
use App\Models\Batch;
use App\Models\Branch;
use App\Models\Facility;
use App\Models\Patient;
use App\Models\Payer;
use App\Models\Price;
use App\Models\Product;
use App\Models\Service;
use App\Models\TestComponent;
use App\Models\User;
use App\Models\Visit;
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

        if (
            ! $isTestingInMemory
            && (! is_string($database) || preg_match(self::DEMO_DATABASE_PATTERN, $database) !== 1)
        ) {
            throw new RuntimeException(
                'Use a separate database named with "demo" or "test", for example clinic_demo.',
            );
        }
    }

    private function seedDemoRecords(Facility $facility, Branch $branch, User $actor): void
    {
        $cashPayer = $this->seedPayer($facility, 'DEMO-CASH', 'DEMO ONLY - Cash payer', 'cash');
        $sponsorPayer = $this->seedPayer($facility, 'DEMO-SPONSOR', 'DEMO ONLY - Sponsor payer', 'sponsor');
        $consultationService = $this->seedService(
            $facility,
            'DEMO-CONSULT',
            'DEMO ONLY - Consultation',
            'consultation',
        );
        $laboratoryService = $this->seedService(
            $facility,
            'DEMO-LAB',
            'DEMO ONLY - Training laboratory test',
            'laboratory',
        );

        foreach ([$consultationService, $laboratoryService] as $service) {
            $this->seedPrice($facility, $service, null);
            $this->seedPrice($facility, $service, $sponsorPayer);
        }

        TestComponent::withoutGlobalScopes()->updateOrCreate(
            [
                'facility_id' => $facility->id,
                'service_id' => $laboratoryService->id,
                'name' => 'DEMO ONLY - Training result field',
            ],
            [
                'unit' => null,
                'reference_range' => 'DEMO ONLY - not a clinical reference range',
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
            'DEMO ONLY - Routine queue patient',
            false,
        );
        $this->seedQueueCase(
            $actor,
            $branch,
            $sponsorPayer,
            $consultationService,
            $request,
            'DEMO-0002',
            'DEMO ONLY - Sponsored queue patient',
            false,
        );
        $this->seedQueueCase(
            $actor,
            $branch,
            $cashPayer,
            $consultationService,
            $request,
            'DEMO-0003',
            'DEMO ONLY - Emergency queue patient',
            true,
        );

        $this->seedTrainingStock($facility, $actor, $request);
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

    private function seedPrice(Facility $facility, Service $service, ?Payer $payer): void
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
                'amount' => '1.00',
                'effective_from' => '2020-01-01',
            ]);
        }

        $price->update(['amount' => '1.00', 'effective_to' => null]);
    }

    private function seedQueueCase(
        User $actor,
        Branch $branch,
        Payer $payer,
        Service $consultationService,
        Request $request,
        string $patientNumber,
        string $name,
        bool $isEmergency,
    ): void {
        $patient = Patient::withoutGlobalScopes()->updateOrCreate(
            [
                'facility_id' => $actor->facility_id,
                'patient_number' => $patientNumber,
            ],
            [
                'branch_id' => $branch->id,
                'name' => $name,
                'sex' => null,
                'national_id' => null,
                'date_of_birth' => null,
                'age_years' => null,
                'age_estimated' => false,
                'phone' => null,
                'address' => 'DEMO ONLY',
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

    private function seedTrainingStock(Facility $facility, User $actor, Request $request): void
    {
        $product = Product::withoutGlobalScopes()->updateOrCreate(
            ['facility_id' => $facility->id, 'code' => 'DEMO-TRAINING-SUPPLY'],
            [
                'name' => 'DEMO ONLY - Training item, not medicine',
                'generic_name' => null,
                'dosage_form' => null,
                'strength' => null,
                'unit' => 'pack',
                'reorder_level' => '10.000',
                'is_active' => true,
            ],
        );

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
                    'reason' => 'DEMO ONLY - training alert data, not for clinical use.',
                ],
                $request,
            );
        }
    }
}
