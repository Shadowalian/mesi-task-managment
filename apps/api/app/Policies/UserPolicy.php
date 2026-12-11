<?php

namespace App\Policies;

use App\Enums\RoleName;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('users.manage') || $user->can('users.view');
    }

    public function view(User $user, User $model): bool
    {
        return $user->is($model) || $user->can('users.manage') || $user->can('users.view');
    }

    public function create(User $user): bool
    {
        return $user->can('users.manage');
    }

    public function update(User $user, User $model): bool
    {
        return $user->is($model) || $user->can('users.manage');
    }

    public function delete(User $user, User $model): bool
    {
        if ($user->is($model) || ! $user->can('users.manage')) {
            return false;
        }

        // Managers (and super admins) cannot be deleted from the team.
        return ! $model->hasAnyRole([
            RoleName::Manager->value,
            RoleName::SuperAdmin->value,
        ]);
    }
}
