<?php

namespace App\Models;

use App\Concerns\BelongsToFacility;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $facility_id
 * @property string $branch_id
 * @property string $visit_id
 * @property string $patient_id
 * @property string|null $recorded_by
 * @property int|null $age_years
 * @property array<int, string>|null $abnormal_flags
 * @property Carbon $recorded_at
 */
#[Fillable([
    'facility_id',
    'branch_id',
    'visit_id',
    'patient_id',
    'recorded_by',
    'age_years',
    'temperature_c',
    'pulse_rate',
    'respiratory_rate',
    'systolic_bp',
    'diastolic_bp',
    'oxygen_saturation',
    'weight_kg',
    'height_cm',
    'pain_score',
    'abnormal_flags',
    'notes',
    'recorded_at',
])]
class Vital extends Model
{
    use BelongsToFacility, HasUuids;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'age_years' => 'integer',
            'temperature_c' => 'decimal:1',
            'weight_kg' => 'decimal:2',
            'height_cm' => 'decimal:2',
            'abnormal_flags' => 'array',
            'recorded_at' => 'datetime',
        ];
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }
}
