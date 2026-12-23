<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasPermissionTo('users.view');
    }

    public function view(User $user, User $model): bool
    {
        return $this->viewAny($user)
            && $model->facility_id === $user->facility_id;
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->hasPermissionTo('users.create');
    }

    public function update(User $user, User $model): bool
    {
        return $user->is_active
            && $user->hasPermissionTo('users.update')
            && ($user->isAdmin() || ! $model->isAdmin())
            && $model->facility_id === $user->facility_id;
    }

    public function resetPassword(User $user, User $model): bool
    {
        return $user->is_active
            && $user->hasPermissionTo('users.reset_password')
            && ($user->isAdmin() || ! $model->isAdmin())
            && $model->facility_id === $user->facility_id;
    }
}
