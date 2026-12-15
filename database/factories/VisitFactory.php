<?php

namespace Database\Factories;

use App\Models\Patient;
use App\Models\Visit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Visit>
 */
class VisitFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'patient_id' => Patient::factory(),
            'facility_id' => fn (array $attributes): string => Patient::withoutGlobalScopes()
                ->findOrFail($attributes['patient_id'])
                ->facility_id,
            'branch_id' => fn (array $attributes): string => Patient::withoutGlobalScopes()
                ->findOrFail($attributes['patient_id'])
                ->branch_id,
            'payer_id' => null,
            'status' => 'open',
            'emergency' => false,
            'started_at' => now(),
            'closed_at' => null,
            'closed_reason' => null,
        ];
    }
}
