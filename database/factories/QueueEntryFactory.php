<?php

namespace Database\Factories;

use App\Models\QueueEntry;
use App\Models\Visit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QueueEntry>
 */
class QueueEntryFactory extends Factory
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
            'status' => 'waiting',
            'emergency' => fn (array $attributes): bool => Visit::withoutGlobalScopes()
                ->whereKey($attributes['visit_id'])
                ->valueOrFail('emergency'),
            'queued_at' => now(),
        ];
    }
}
