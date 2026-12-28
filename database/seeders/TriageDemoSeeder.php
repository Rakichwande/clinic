<?php

namespace Database\Seeders;

use App\Actions\Queue\SendToQueue;
use App\Actions\Visits\StartVisit;
use App\Models\Branch;
use App\Models\Facility;
use App\Models\Patient;
use App\Models\Payer;
use App\Models\QueueEntry;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Adds made-up insured patients to the queue, plus one emergency in a triage room. Each run adds a new set.
 * Run InteractiveDemoSeeder first.
 */
class TriageDemoSeeder extends Seeder
{
    public function run(StartVisit $startVisit, SendToQueue $sendToQueue): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Triage demo patients can only be seeded in local or testing environments.');
        }

        $facility = Facility::query()->where('code', 'DEMO-SS-01')->firstOrFail();
        $branch = Branch::withoutGlobalScopes()
            ->where('facility_id', $facility->id)
            ->where('code', 'MAIN')
            ->firstOrFail();
        $admin = User::query()
            ->where('facility_id', $facility->id)
            ->where('username', 'demo.admin')
            ->firstOrFail();

        Auth::login($admin);

        try {
            // Insured patients skip the cashier, so these can be sent to triage at once.
            $payerId = Payer::query()
                ->where('facility_id', $facility->id)
                ->where('type', 'sponsor')
                ->orderBy('code')
                ->value('id');

            // name, sex, age, town, emergency
            $patients = [
                ['Achol Deng Mayen', 'female', 31, 'Munuki', false],
                ['Wani Lokosang', 'male', 47, 'Kator', false],
                ['Nyibol Garang', 'female', 4, 'Gudele', false],
                ['Ladu Marko', 'male', 68, 'Juba Town', true],
                ['Yar Kuol Ajith', 'female', 22, 'Munuki', false],
                ['Loku James Pitia', 'male', 36, 'Kator', false],
            ];

            DB::transaction(function () use ($patients, $facility, $branch, $admin, $payerId, $startVisit, $sendToQueue): void {
                foreach ($patients as [$name, $sex, $age, $town, $emergency]) {
                    $patient = Patient::create([
                        'facility_id' => $facility->id,
                        'branch_id' => $branch->id,
                        'patient_number' => 'TRI-'.Str::upper(Str::random(6)),
                        'name' => $name,
                        'sex' => $sex,
                        'age_years' => $age,
                        'age_estimated' => true,
                        'town' => $town,
                        'address' => "{$town}, Juba",
                    ]);
                    $request = Request::create('/triage-demo-seeder', 'POST');
                    $visit = $startVisit->handle(
                        $admin,
                        $patient,
                        $branch->id,
                        ['payer_id' => $payerId, 'emergency' => $emergency],
                        $request,
                    );
                    $sendToQueue->handle($admin, $visit, $branch->id, $request, $emergency ? $this->quietestTriageRoom($branch) : null);
                }
            });
        } finally {
            Auth::logout();
        }
    }

    /** Emergencies may share a room, so take the one with the fewest patients. */
    private function quietestTriageRoom(Branch $branch): ?string
    {
        return Room::withoutGlobalScopes()
            ->where('branch_id', $branch->id)
            ->where('type', 'triage')
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->sortBy(fn (Room $room): int => QueueEntry::withoutGlobalScopes()
                ->where('room_id', $room->id)
                ->whereIn('status', ['waiting', 'triaged'])
                ->count())
            ->first()?->id;
    }
}
