<?php

namespace App\Models;

use App\Concerns\BelongsToFacility;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $facility_id
 * @property string $branch_id
 * @property string $visit_id
 * @property string $patient_id
 * @property string $service_id
 * @property string $ordered_by
 * @property string $status
 * @property string|null $clinical_notes
 * @property Carbon $ordered_at
 * @property string|null $sample_collected_by
 * @property Carbon|null $sample_collected_at
 * @property string|null $specimen
 * @property Carbon|null $sample_received_at
 * @property int|null $turnaround_time
 * @property string|null $turnaround_unit
 * @property string|null $specimen_condition
 * @property string|null $sample_tag
 */
#[Fillable([
    'facility_id',
    'branch_id',
    'visit_id',
    'patient_id',
    'service_id',
    'ordered_by',
    'status',
    'clinical_notes',
    'ordered_at',
    'sample_collected_by',
    'sample_collected_at',
    'specimen',
    'sample_received_at',
    'turnaround_time',
    'turnaround_unit',
    'specimen_condition',
    'sample_tag',
])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use BelongsToFacility, HasFactory, HasUuids;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ordered_at' => 'datetime',
            'sample_collected_at' => 'datetime',
            'sample_received_at' => 'datetime',
            'turnaround_time' => 'integer',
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

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function orderedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ordered_by');
    }

    public function sampleCollector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sample_collected_by');
    }

    public function labResults(): HasMany
    {
        return $this->hasMany(LabResult::class);
    }
}
