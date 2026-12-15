<?php

namespace App\Models;

use App\Concerns\BelongsToFacility;
use Database\Factories\PatientFactory;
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
 * @property string $patient_number
 * @property string $name
 * @property string|null $sex
 * @property string|null $national_id
 * @property Carbon|null $date_of_birth
 * @property int|null $age_years
 * @property bool $age_estimated
 * @property string|null $phone
 * @property string|null $address
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'facility_id',
    'branch_id',
    'patient_number',
    'name',
    'sex',
    'national_id',
    'date_of_birth',
    'age_years',
    'age_estimated',
    'phone',
    'address',
])]
class Patient extends Model
{
    /** @use HasFactory<PatientFactory> */
    use BelongsToFacility, HasFactory, HasUuids;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'age_years' => 'integer',
            'age_estimated' => 'boolean',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class);
    }
}
