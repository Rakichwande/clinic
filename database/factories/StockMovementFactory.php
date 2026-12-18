<?php

namespace Database\Factories;

use App\Models\Batch;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockMovement>
 */
class StockMovementFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'batch_id' => Batch::factory(),
            'facility_id' => fn (array $attributes): string => Batch::withoutGlobalScopes()
                ->whereKey($attributes['batch_id'])
                ->valueOrFail('facility_id'),
            'prescription_id' => null,
            'performed_by' => fn (array $attributes): string => User::factory()
                ->create(['facility_id' => $attributes['facility_id']])
                ->getKey(),
            'movement_type' => 'adjustment',
            'quantity_change' => '1.000',
            'quantity_before' => '0.000',
            'quantity_after' => '1.000',
            'unit_cost' => null,
            'reason' => 'Inventory count correction',
            'occurred_at' => now(),
        ];
    }
}
