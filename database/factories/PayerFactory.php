<?php

namespace Database\Factories;

use App\Models\Facility;
use App\Models\Payer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payer>
 */
class PayerFactory extends Factory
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
            'code' => strtoupper(fake()->unique()->bothify('PAY-####')),
            'name' => fake()->company(),
            'type' => 'cash',
            'is_active' => true,
        ];
    }
}
