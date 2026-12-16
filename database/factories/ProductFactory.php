<?php

namespace Database\Factories;

use App\Models\Facility;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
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
            'code' => strtoupper(fake()->unique()->bothify('DRG-####')),
            'name' => fake()->words(2, true),
            'generic_name' => null,
            'dosage_form' => 'tablet',
            'strength' => null,
            'unit' => 'tablet',
            'reorder_level' => '0.000',
            'is_active' => true,
        ];
    }
}
