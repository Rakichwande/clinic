<?php

namespace App\Models;

use App\Concerns\BelongsToFacility;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'facility_id',
    'branch_id',
    'opened_by',
    'closed_by',
    'status',
    'opening_ssp',
    'opening_usd',
    'expected_ssp',
    'expected_usd',
    'counted_ssp',
    'counted_usd',
    'variance_ssp',
    'variance_usd',
    'opened_at',
    'closed_at',
    'notes',
])]
class CashShift extends Model
{
    use BelongsToFacility, HasUuids;

    protected function casts(): array
    {
        return [
            'opening_ssp' => 'decimal:2',
            'opening_usd' => 'decimal:2',
            'expected_ssp' => 'decimal:2',
            'expected_usd' => 'decimal:2',
            'counted_ssp' => 'decimal:2',
            'counted_usd' => 'decimal:2',
            'variance_ssp' => 'decimal:2',
            'variance_usd' => 'decimal:2',
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function openedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
