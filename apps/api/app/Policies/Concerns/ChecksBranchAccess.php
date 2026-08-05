<?php

namespace App\Policies\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

trait ChecksBranchAccess
{
    protected function sameBranch(User $user, Model $model): bool
    {
        if ($user->can('branches.view_all')) {
            return true;
        }

        if (! isset($model->branch_id) || $model->branch_id === null) {
            return true;
        }

        return $user->canAccessBranch((int) $model->branch_id);
    }
}
