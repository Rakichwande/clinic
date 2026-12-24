<?php

namespace App\Models;

use App\Concerns\BelongsToFacility;
use Database\Factories\QueueEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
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
 * @property string|null $room_id
 * @property string|null $from_room_id
 * @property string|null $return_room_id
 * @property string $status
 * @property bool $emergency
 * @property Carbon $queued_at
 * @property Carbon|null $arrived_at
 */
#[Fillable([
    'facility_id',
    'branch_id',
    'visit_id',
    'patient_id',
    'room_id',
    'from_room_id',
    'return_room_id',
    'destination_room_id',
    'doctor_room_id',
    'handover_note',
    'status',
    'emergency',
    'queued_at',
    'arrived_at',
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
            'arrived_at' => 'datetime',
        ];
    }

    /** Patients the doctor has to act on: newly triaged, sent back, or with a medicine still waiting. */
    public function scopeAwaitingDoctor(Builder $query): Builder
    {
        return $query->where(fn (Builder $query) => $query
            ->where('status', 'triaged')
            ->orWhere(fn (Builder $query) => $query
                ->where('status', 'consulted')
                ->where(fn (Builder $query) => $query
                    ->whereHas('fromRoom', fn (Builder $query) => $query->whereIn('type', ['laboratory', 'billing', 'pharmacy']))
                    ->orWhereHas('visit.prescriptions', fn (Builder $query) => $query
                        ->whereNotNull('product_id')
                        ->where('status', 'prescribed')))));
    }

    /** @return BelongsTo<Visit, $this> */
    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }

    /** @return BelongsTo<Patient, $this> */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsTo<Room, $this> */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /** @return BelongsTo<Room, $this> */
    public function destinationRoom(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'destination_room_id');
    }

    /** @return BelongsTo<Room, $this> */
    public function fromRoom(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'from_room_id');
    }
}
