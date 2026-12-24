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
 * @property string $order_id
 * @property string $test_component_id
 * @property string $result_value
 * @property string|null $notes
 * @property string $entered_by
 * @property Carbon $entered_at
 * @property string|null $approved_by
 * @property Carbon|null $approved_at
 */
#[Fillable([
    'facility_id',
    'order_id',
    'test_component_id',
    'result_value',
    'notes',
    'interpretation',
    'is_anomalous',
    'entered_by',
    'entered_at',
    'approved_by',
    'approved_at',
])]
class LabResult extends Model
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
            'entered_at' => 'datetime',
            'approved_at' => 'datetime',
            'is_anomalous' => 'boolean',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<TestComponent, $this> */
    public function testComponent(): BelongsTo
    {
        return $this->belongsTo(TestComponent::class);
    }

    public function enteredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entered_by');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
