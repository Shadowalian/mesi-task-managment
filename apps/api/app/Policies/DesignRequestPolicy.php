<?php

namespace App\Policies;

use App\Models\DesignRequest;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchAccess;

class DesignRequestPolicy
{
    use ChecksBranchAccess;

    public function viewAny(User $user): bool
    {
        return $user->can('design_requests.view') || $user->can('design_requests.manage');
    }

    public function view(User $user, DesignRequest $designRequest): bool
    {
        if ((int) $designRequest->assigned_designer_id === (int) $user->id) {
            return true;
        }

        return ($user->can('design_requests.view') || $user->can('design_requests.manage'))
            && $this->sameBranch($user, $designRequest);
    }

    public function create(User $user): bool
    {
        return $user->can('design_requests.manage');
    }

    public function assign(User $user, DesignRequest $designRequest): bool
    {
        return $user->can('design_requests.manage') && $this->sameBranch($user, $designRequest);
    }

    public function update(User $user, DesignRequest $designRequest): bool
    {
        return (int) $designRequest->assigned_designer_id === (int) $user->id
            || ($user->can('design_requests.manage') && $this->sameBranch($user, $designRequest));
    }
}
