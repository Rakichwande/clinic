<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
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
            'service_id' => fn (array $attributes): string => Service::factory()
                ->create([
                    'facility_id' => $attributes['facility_id'],
                    'category' => 'laboratory',
                ])
                ->getKey(),
            'ordered_by' => fn (array $attributes): string => User::factory()
                ->create(['facility_id' => $attributes['facility_id']])
                ->getKey(),
            'status' => 'ordered',
            'clinical_notes' => null,
            'ordered_at' => now(),
        ];
    }
}
