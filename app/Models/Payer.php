<?php

namespace App\Models;

use App\Concerns\BelongsToFacility;
use Database\Factories\PayerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['facility_id', 'code', 'name', 'type', 'is_active'])]
class Payer extends Model
{
    /** @use HasFactory<PayerFactory> */
    use BelongsToFacility, HasFactory, HasUuids;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function prices(): HasMany
    {
        return $this->hasMany(Price::class);
    }

    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class);
    }
}
