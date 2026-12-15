<?php

namespace Database\Factories;

use App\Models\Price;
use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Price>
 */
class PriceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'service_id' => Service::factory(),
            'facility_id' => fn (array $attributes): string => Service::withoutGlobalScopes()
                ->whereKey($attributes['service_id'])
                ->valueOrFail('facility_id'),
            'payer_id' => null,
            'currency' => 'SSP',
            'amount' => fake()->randomFloat(2, 1, 1000),
            'effective_from' => today()->toDateString(),
            'effective_to' => null,
        ];
    }
}
