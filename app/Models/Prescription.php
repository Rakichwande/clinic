<?php

namespace App\Models;

use App\Concerns\BelongsToFacility;
use Database\Factories\PrescriptionFactory;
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
 * @property string $prescriber_id
 * @property string|null $product_id
 * @property string|null $external_name
 * @property string|null $dose
 * @property string|null $route
 * @property string|null $frequency
 * @property string|null $duration
 * @property string|null $quantity
 * @property string|null $instructions
 * @property string $status
 * @property Carbon $prescribed_at
 */
#[Fillable([
    'facility_id',
    'branch_id',
    'visit_id',
    'patient_id',
    'prescriber_id',
    'product_id',
    'external_name',
    'dose',
    'route',
    'frequency',
    'duration',
    'quantity',
    'instructions',
    'status',
    'prescribed_at',
])]
class Prescription extends Model
{
    /** @use HasFactory<PrescriptionFactory> */
    use BelongsToFacility, HasFactory, HasUuids;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'prescribed_at' => 'datetime',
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

    public function prescriber(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prescriber_id');
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}
