<?php

namespace App\Actions\Triage;

use App\Actions\Audit\RecordAuditEvent;
use App\Models\Patient;
use App\Models\QueueEntry;
use App\Models\Room;
use App\Models\User;
use App\Models\Visit;
use App\Models\Vital;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordVitals
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(
        User $actor,
        Visit $visit,
        string $branchId,
        array $data,
        Request $request,
    ): Vital {
        return DB::transaction(function () use ($actor, $visit, $branchId, $data, $request): Vital {
            $roomId = $request->session()->get('room_id');
            $triageRoom = is_string($roomId)
                ? Room::withoutGlobalScopes()
                    ->where('facility_id', $actor->facility_id)
                    ->where('branch_id', $branchId)
                    ->where('type', 'triage')
                    ->where('is_active', true)
                    ->whereKey($roomId)
                    ->first()
                : null;

            if ($triageRoom === null) {
                throw ValidationException::withMessages([
                    'visit' => 'Sign in to an active triage room before recording vitals.',
                ]);
            }

            $lockedVisit = Visit::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('branch_id', $branchId)
                ->whereKey($visit->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedVisit->status !== 'open') {
                throw ValidationException::withMessages([
                    'visit' => 'Only open visits can have triage vitals recorded.',
                ]);
            }

            $queueEntry = QueueEntry::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('branch_id', $branchId)
                ->where('visit_id', $lockedVisit->id)
                ->whereIn('status', ['waiting', 'triaged'])
                ->lockForUpdate()
                ->first();

            if ($queueEntry === null) {
                throw ValidationException::withMessages([
                    'visit' => 'Only patients waiting for or currently in triage can have vitals recorded.',
                ]);
            }

            if ($queueEntry->room_id !== $triageRoom->id) {
                throw ValidationException::withMessages([
                    'visit' => 'Only patients in your signed-in triage room can have vitals recorded.',
                ]);
            }

            $patient = Patient::query()
                ->where('facility_id', $actor->facility_id)
                ->whereKey($lockedVisit->patient_id)
                ->firstOrFail();

            $ageYears = $patient->date_of_birth?->age ?? $patient->age_years;
            $measurements = Arr::only($data, [
                'temperature_c',
                'pulse_rate',
                'respiratory_rate',
                'systolic_bp',
                'diastolic_bp',
                'oxygen_saturation',
                'weight_kg',
                'height_cm',
                'pain_score',
            ]);

            $vital = Vital::create([
                'facility_id' => $actor->facility_id,
                'branch_id' => $branchId,
                'visit_id' => $lockedVisit->id,
                'patient_id' => $patient->id,
                'recorded_by' => $actor->id,
                'age_years' => $ageYears,
                ...$measurements,
                'abnormal_flags' => $this->abnormalFlags($ageYears, $measurements),
                'notes' => $data['notes'] ?? null,
                'recorded_at' => now(),
            ]);

            $queueEntry->update(['status' => 'triaged']);

            $this->recordAuditEvent->handle(
                $actor,
                'vitals.recorded',
                $request,
                $vital,
                ['visit_id' => $lockedVisit->id],
            );

            return $vital;
        });
    }

    /**
     * @param  array<string, mixed>  $measurements
     * @return array<int, string>
     */
    private function abnormalFlags(?int $ageYears, array $measurements): array
    {
        if ($ageYears === null) {
            return [];
        }

        /** @var array<int, array{min_age_years: int, max_age_years: int|null, approved_by: string, approved_at: string, vitals: array<string, array{min?: int|float|null, max?: int|float|null}>}> $ranges */
        $ranges = config('triage.vital_reference_ranges', []);
        $flags = [];

        foreach ($ranges as $range) {
            if (
                trim($range['approved_by']) === ''
                || trim($range['approved_at']) === ''
                || $ageYears < $range['min_age_years']
                || ($range['max_age_years'] !== null && $ageYears > $range['max_age_years'])
            ) {
                continue;
            }

            foreach ($range['vitals'] as $name => $bounds) {
                $value = $measurements[$name] ?? null;

                if (! is_numeric($value)) {
                    continue;
                }

                if (
                    (isset($bounds['min']) && $value < $bounds['min'])
                    || (isset($bounds['max']) && $value > $bounds['max'])
                ) {
                    $flags[] = $name;
                }
            }
        }

        return array_values(array_unique($flags));
    }
}
