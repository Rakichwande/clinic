<?php

namespace Database\Factories;

use App\Models\Batch;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Batch>
 */
class BatchFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'facility_id' => fn (array $attributes): string => Product::withoutGlobalScopes()
                ->whereKey($attributes['product_id'])
                ->valueOrFail('facility_id'),
            'batch_number' => strtoupper(fake()->unique()->bothify('BATCH-####')),
            'expiry_date' => today()->addYear()->toDateString(),
            'quantity_on_hand' => '0.000',
            'unit_cost' => null,
        ];
    }
}
