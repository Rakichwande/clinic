<?php

namespace Database\Factories;

use App\Models\Prescription;
use App\Models\Product;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Prescription>
 */
class PrescriptionFactory extends Factory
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
            'prescriber_id' => fn (array $attributes): string => User::factory()
                ->create(['facility_id' => $attributes['facility_id']])
                ->getKey(),
            'product_id' => fn (array $attributes): string => Product::factory()
                ->create(['facility_id' => $attributes['facility_id']])
                ->getKey(),
            'external_name' => null,
            'dose' => '1 tablet',
            'route' => 'oral',
            'frequency' => 'Once daily',
            'duration' => '5 days',
            'quantity' => '5.000',
            'instructions' => null,
            'status' => 'prescribed',
            'prescribed_at' => now(),
        ];
    }
}
