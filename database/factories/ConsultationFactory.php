<?php

namespace Database\Factories;

use App\Models\Consultation;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Consultation>
 */
class ConsultationFactory extends Factory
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
            'clinician_id' => fn (array $attributes): string => User::factory()
                ->create(['facility_id' => $attributes['facility_id']])
                ->getKey(),
            'chief_complaint' => fake()->sentence(),
            'history' => fake()->paragraph(),
            'examination' => fake()->paragraph(),
            'assessment' => fake()->paragraph(),
            'plan' => fake()->paragraph(),
            'recorded_at' => now(),
        ];
    }
}
