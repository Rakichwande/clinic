<?php

namespace App\Models;

use App\Concerns\BelongsToFacility;
use Database\Factories\QueueEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $facility_id
 * @property string $branch_id
 * @property string $visit_id
 * @property string $patient_id
 * @property string $status
 * @property bool $emergency
 * @property Carbon $queued_at
 */
#[Fillable([
    'facility_id',
    'branch_id',
    'visit_id',
    'patient_id',
    'status',
    'emergency',
    'queued_at',
])]
class QueueEntry extends Model
{
    /** @use HasFactory<QueueEntryFactory> */
    use BelongsToFacility, HasFactory, HasUuids;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'emergency' => 'boolean',
            'queued_at' => 'datetime',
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

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
