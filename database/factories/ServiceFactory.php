<?php

namespace Database\Factories;

use App\Models\Facility;
use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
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
            'code' => strtoupper(fake()->unique()->bothify('SVC-####')),
            'name' => fake()->words(2, true),
            'category' => 'consultation',
            'is_active' => true,
        ];
    }
}
