<?php

namespace Database\Factories;

use App\Models\Consultation;
use App\Models\Diagnosis;
use App\Models\Visit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Diagnosis>
 */
class DiagnosisFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'consultation_id' => Consultation::factory(),
            'visit_id' => fn (array $attributes): string => Consultation::withoutGlobalScopes()
                ->whereKey($attributes['consultation_id'])
                ->valueOrFail('visit_id'),
            'facility_id' => fn (array $attributes): string => Visit::withoutGlobalScopes()
                ->whereKey($attributes['visit_id'])
                ->valueOrFail('facility_id'),
            'icd_code' => null,
            'diagnosis' => fake()->sentence(),
            'type' => 'provisional',
            'recorded_at' => now(),
        ];
    }
}
