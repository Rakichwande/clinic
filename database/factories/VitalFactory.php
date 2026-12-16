<?php

namespace Database\Factories;

use App\Models\Visit;
use App\Models\Vital;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vital>
 */
class VitalFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'visit_id' => Visit::factory(),
            'facility_id' => fn (array $attributes): string => Visit::withoutGlobalScopes()
                ->whereKey($attributes['visit_id'])
                ->valueOrFail('facility_id'),
            'branch_id' => fn (array $attributes): string => Visit::withoutGlobalScopes()
                ->whereKey($attributes['visit_id'])
                ->valueOrFail('branch_id'),
            'patient_id' => fn (array $attributes): string => Visit::withoutGlobalScopes()
                ->whereKey($attributes['visit_id'])
                ->valueOrFail('patient_id'),
            'recorded_by' => null,
            'age_years' => 35,
            'temperature_c' => '37.0',
            'pulse_rate' => 80,
            'respiratory_rate' => 16,
            'systolic_bp' => 120,
            'diastolic_bp' => 80,
            'oxygen_saturation' => 98,
            'weight_kg' => '70.00',
            'height_cm' => '170.00',
            'pain_score' => 0,
            'abnormal_flags' => [],
            'notes' => null,
            'recorded_at' => now(),
        ];
    }
}
