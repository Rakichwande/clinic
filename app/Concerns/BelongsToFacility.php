<?php

namespace App\Concerns;

use App\Models\Facility;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

trait BelongsToFacility
{
    protected static function bootBelongsToFacility(): void
    {
        static::addGlobalScope('facility', function (Builder $builder): void {
            $facilityId = Auth::user()?->facility_id;

            if (! is_string($facilityId) || $facilityId === '') {
                $builder->whereRaw('1 = 0');

                return;
            }

            $builder->where(
                $builder->getModel()->qualifyColumn('facility_id'),
                $facilityId,
            );
        });
    }

    /** @return BelongsTo<Facility, $this> */
    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }
}
