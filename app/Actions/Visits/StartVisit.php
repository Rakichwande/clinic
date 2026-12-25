<?php

namespace App\Actions\Visits;

use App\Actions\Audit\RecordAuditEvent;
use App\Models\Branch;
use App\Models\Patient;
use App\Models\PatientMembership;
use App\Models\Payer;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StartVisit
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(
        User $actor,
        Patient $patient,
        string $branchId,
        array $data,
        Request $request,
    ): Visit {
        return DB::transaction(function () use ($actor, $patient, $branchId, $data, $request): Visit {
            Branch::query()
                ->where('facility_id', $actor->facility_id)
                ->whereKey($branchId)
                ->firstOrFail();

            if ($patient->facility_id !== $actor->facility_id) {
                abort(404);
            }

            $payer = filled($data['payer_id'] ?? null)
                ? Payer::query()->where('facility_id', $actor->facility_id)->find($data['payer_id'])
                : null;
            $memberNumber = null;

            if ($payer?->type === 'sponsor') {
                $membership = PatientMembership::query()->firstOrNew([
                    'facility_id' => $actor->facility_id,
                    'patient_id' => $patient->id,
                    'payer_id' => $payer->id,
                ]);
                $memberNumber = filled($data['member_number'] ?? null) ? $data['member_number'] : $membership->member_number;

                if (filled($memberNumber)) {
                    $membership->fill(['member_number' => $memberNumber])->save();
                }
            }

            $visit = Visit::create([
                'facility_id' => $actor->facility_id,
                'branch_id' => $branchId,
                'patient_id' => $patient->id,
                'payer_id' => $data['payer_id'] ?? null,
                'member_number' => $memberNumber,
                'status' => 'open',
                'emergency' => $data['emergency'],
                'started_at' => now(),
            ]);

            $this->recordAuditEvent->handle(
                $actor,
                'visits.started',
                $request,
                $visit,
                ['emergency' => $visit->emergency],
            );

            return $visit;
        });
    }
}
