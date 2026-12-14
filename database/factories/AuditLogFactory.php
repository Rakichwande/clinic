<?php

namespace Database\Factories;

use App\Models\AuditLog;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuditLog>
 */
class AuditLogFactory extends Factory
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
            'user_id' => fn (array $attributes) => User::factory()
                ->create(['facility_id' => $attributes['facility_id']])
                ->getKey(),
            'event' => 'auth.login',
            'subject_type' => null,
            'subject_id' => null,
            'metadata' => null,
            'ip_address' => null,
            'user_agent' => null,
        ];
    }
}
