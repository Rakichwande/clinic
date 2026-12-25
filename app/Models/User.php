<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $facility_id
 * @property string $role_id
 * @property string $username
 * @property string $name
 * @property string|null $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property bool $is_active
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['facility_id', 'role_id', 'username', 'name', 'email', 'password', 'is_active', 'all_branches'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasUuids, Notifiable;

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /** @return BelongsToMany<Branch, $this> */
    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class);
    }

    public function canAccessBranch(string $branchId): bool
    {
        $branches = $this->all_branches
            ? Branch::withoutGlobalScope('facility')
            : $this->branches()->withoutGlobalScope('facility');

        return $branches->where('branches.facility_id', $this->facility_id)->where('branches.id', $branchId)->exists();
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function hasPermissionTo(string $permission): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $role = $this->role;

        return $role !== null
            && $role->facility_id === $this->facility_id
            && ($role->name === Role::ADMIN
                || in_array($permission, $role->permissions, true));
    }

    public function isAdmin(): bool
    {
        $role = $this->role;

        return $this->is_active
            && $role !== null
            && $role->facility_id === $this->facility_id
            && $role->name === Role::ADMIN;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'all_branches' => 'boolean',
        ];
    }
}
