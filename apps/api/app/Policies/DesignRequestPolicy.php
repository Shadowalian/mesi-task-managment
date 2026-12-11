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

        if (! $user->can('design_requests.view') && ! $user->can('design_requests.manage')) {
            return false;
        }

        $order = $designRequest->order()->withoutGlobalScopes()->first();

        if ($user->can('branches.view_all')) {
            return true;
        }

        return $this->canRunOrderDesk($user, $order);
    }

    public function create(User $user): bool
    {
        return $user->can('design_requests.manage');
    }

    public function assign(User $user, DesignRequest $designRequest): bool
    {
        if (! $user->can('design_requests.manage')) {
            return false;
        }

        $order = $designRequest->order()->withoutGlobalScopes()->first();

        return $this->canRunOrderDesk($user, $order);
    }

    public function update(User $user, DesignRequest $designRequest): bool
    {
        if ((int) $designRequest->assigned_designer_id === (int) $user->id) {
            return true;
        }

        if (! $user->can('design_requests.manage')) {
            return false;
        }

        $order = $designRequest->order()->withoutGlobalScopes()->first();

        return $this->canRunOrderDesk($user, $order);
    }
}
