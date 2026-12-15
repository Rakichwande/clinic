<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Facility;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Patient>
 */
class PatientFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'facility_id' => Facility::factory(),
            'branch_id' => fn (array $attributes): BranchFactory => Branch::factory()
                ->state(['facility_id' => $attributes['facility_id']]),
            'patient_number' => fake()->unique()->numerify('P-##########'),
            'name' => fake()->name(),
            'sex' => fake()->randomElement(['female', 'male']),
            'national_id' => null,
            'date_of_birth' => fake()->dateTimeBetween('-80 years', '-18 years')->format('Y-m-d'),
            'age_years' => null,
            'age_estimated' => false,
            'phone' => fake()->phoneNumber(),
            'address' => fake()->address(),
        ];
    }
}
