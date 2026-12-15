<?php

namespace Database\Factories;

use App\Models\Charge;
use App\Models\Service;
use App\Models\Visit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Charge>
 */
class ChargeFactory extends Factory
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
            'service_id' => fn (array $attributes): ServiceFactory => Service::factory()
                ->state(['facility_id' => $attributes['facility_id']]),
            'payer_id' => null,
            'charge_source_type' => 'consultation',
            'charge_source_id' => fn (array $attributes): string => $attributes['visit_id'],
            'currency' => 'SSP',
            'quantity' => 1,
            'unit_price' => '250.00',
            'total_amount' => '250.00',
            'status' => 'pending',
            'charged_at' => now(),
        ];
    }
}
