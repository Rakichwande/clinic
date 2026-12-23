<?php

namespace App\Models;

use App\Concerns\BelongsToFacility;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property string $id
 * @property string $facility_id
 * @property string $visit_id
 * @property string $patient_id
 * @property string $category
 * @property string $body
 * @property string|null $removed_by
 */
#[Fillable([
    'facility_id', 'branch_id', 'visit_id', 'patient_id',
    'category', 'body', 'recorded_by', 'removed_by',
])]
class ClinicalEntry extends Model
{
    use BelongsToFacility, HasUuids, SoftDeletes;

    /** Categories that belong to the current visit only. */
    public const VISIT_CATEGORIES = ['complaint', 'present_illness', 'impression'];

    /** Categories that follow the patient from visit to visit. */
    public const PATIENT_CATEGORIES = [
        'medical_history', 'surgical_history', 'family_history',
        'social_history', 'economic_history', 'allergy',
    ];

    public const CATEGORIES = [...self::VISIT_CATEGORIES, ...self::PATIENT_CATEGORIES];

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /**
     * This visit's entries plus the patient's lasting history, up to this visit.
     *
     * @param  Builder<ClinicalEntry>  $query
     */
    public function scopeForVisit(Builder $query, Visit $visit): void
    {
        $query->where('facility_id', $visit->facility_id)
            ->where('patient_id', $visit->patient_id)
            ->where(fn (Builder $q) => $q
                ->where('visit_id', $visit->id)
                ->orWhereIn('category', self::PATIENT_CATEGORIES))
            ->orderBy('created_at')
            ->orderBy('id');
    }
}
