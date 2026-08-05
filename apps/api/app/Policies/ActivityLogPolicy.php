<?php

namespace App\Policies;

use App\Models\ActivityLog;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchAccess;

class ActivityLogPolicy
{
    use ChecksBranchAccess;

    public function viewAny(User $user): bool
    {
        return $user->can('activity_logs.view');
    }

    public function view(User $user, ActivityLog $activityLog): bool
    {
        return $user->can('activity_logs.view') && $this->sameBranch($user, $activityLog);
    }
}
