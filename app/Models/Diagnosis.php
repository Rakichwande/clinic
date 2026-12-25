<?php

namespace App\Models;

use App\Concerns\BelongsToFacility;
use Database\Factories\DiagnosisFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $facility_id
 * @property string $visit_id
 * @property string|null $consultation_id
 * @property string|null $icd_code
 * @property string $diagnosis
 * @property string $type
 * @property Carbon $recorded_at
 */
#[Fillable([
    'facility_id',
    'visit_id',
    'consultation_id',
    'icd_code',
    'diagnosis',
    'type',
    'recorded_by',
    'recorded_at',
])]
class Diagnosis extends Model
{
    /** @use HasFactory<DiagnosisFactory> */
    use BelongsToFacility, HasFactory, HasUuids;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'recorded_at' => 'datetime',
        ];
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }

    public function consultation(): BelongsTo
    {
        return $this->belongsTo(Consultation::class);
    }
}
