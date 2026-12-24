<?php

namespace App\Models;

use App\Concerns\BelongsToFacility;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['facility_id', 'branch_id', 'visit_id', 'service_id', 'performed_by', 'quantity', 'notes', 'performed_at'])]
class TriageProcedure extends Model
{
    use BelongsToFacility, HasUuids;

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'performed_at' => 'datetime'];
    }

    /** @return BelongsTo<Service, $this> */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
