<?php

namespace App\Models;

use App\Concerns\BelongsToFacility;
use Database\Factories\RoleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['facility_id', 'name', 'permissions'])]
class Role extends Model
{
    /** @use HasFactory<RoleFactory> */
    use BelongsToFacility, HasFactory, HasUuids;

    /** The role that holds every permission in its facility. */
    public const ADMIN = 'Admin';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'permissions' => 'array',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
