<?php

namespace App\Actions\Patients;

use App\Actions\Audit\RecordAuditEvent;
use App\Models\Branch;
use App\Models\Facility;
use App\Models\Patient;
use App\Models\PatientMembership;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RegisterPatient
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array{patient: Patient, possibleDuplicate: bool}
     */
    public function handle(User $actor, string $branchId, array $data, Request $request): array
    {
        return DB::transaction(function () use ($actor, $branchId, $data, $request): array {
            Facility::query()
                ->whereKey($actor->facility_id)
                ->lockForUpdate()
                ->firstOrFail();

            Branch::query()
                ->where('facility_id', $actor->facility_id)
                ->whereKey($branchId)
                ->firstOrFail();

            $hasDuplicateIdentifiers = filled($data['national_id'] ?? null)
                || filled($data['phone'] ?? null);
            $possibleDuplicate = $hasDuplicateIdentifiers && Patient::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where(function ($query) use ($data): void {
                    if (filled($data['national_id'] ?? null)) {
                        $query->where('national_id', $data['national_id']);
                    }

                    if (filled($data['phone'] ?? null)) {
                        $query->orWhere(function ($query) use ($data): void {
                            $query->whereRaw('LOWER(name) = ?', [mb_strtolower($data['name'])])
                                ->where('phone', $data['phone']);
                        });
                    }
                })
                ->exists();

            $latestPatientNumber = Patient::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('patient_number', 'like', 'P-%')
                ->orderByDesc('patient_number')
                ->value('patient_number');

            $nextNumber = 1;

            if (is_string($latestPatientNumber)
                && preg_match('/(\d+)$/', $latestPatientNumber, $matches) === 1) {
                $nextNumber = (int) $matches[1] + 1;
            }

            $patient = Patient::create([
                'facility_id' => $actor->facility_id,
                'branch_id' => $branchId,
                'patient_number' => sprintf('P-%010d', $nextNumber),
                'name' => $data['name'],
                'surname' => $data['surname'] ?? null,
                'other_names' => $data['other_names'] ?? null,
                'sex' => $data['sex'] ?? null,
                'national_id' => $data['national_id'] ?? null,
                'id_type' => $data['id_type'] ?? null,
                'date_of_birth' => $data['date_of_birth'] ?? null,
                'age_years' => $data['age_years'] ?? null,
                'age_estimated' => $data['age_estimated'] ?? false,
                'phone' => $data['phone'] ?? null,
                'phone_alt' => $data['phone_alt'] ?? null,
                'address' => $data['address'] ?? null,
                'nationality' => $data['nationality'] ?? null,
                'town' => $data['town'] ?? null,
                'occupation' => $data['occupation'] ?? null,
                'next_of_kin_name' => $data['next_of_kin_name'] ?? null,
                'next_of_kin_phone' => $data['next_of_kin_phone'] ?? null,
                'next_of_kin_relationship' => $data['next_of_kin_relationship'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            if (filled($data['payer_id'] ?? null)) {
                PatientMembership::create([
                    'facility_id' => $actor->facility_id,
                    'patient_id' => $patient->id,
                    'payer_id' => $data['payer_id'],
                    'member_number' => $data['member_number'],
                ]);
            }

            $this->recordAuditEvent->handle($actor, 'patients.registered', $request, $patient);

            return [
                'patient' => $patient,
                'possibleDuplicate' => $possibleDuplicate,
            ];
        });
    }
}
