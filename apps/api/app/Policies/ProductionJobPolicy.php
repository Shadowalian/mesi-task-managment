<?php

namespace App\Policies;

use App\Enums\RoleName;
use App\Models\ProductionJob;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchAccess;

class ProductionJobPolicy
{
    use ChecksBranchAccess;

    public function viewAny(User $user): bool
    {
        return $user->can('production.view') || $user->can('production.manage');
    }

    public function view(User $user, ProductionJob $productionJob): bool
    {
        if (! $user->can('production.view') && ! $user->can('production.manage')) {
            return false;
        }

        if ((int) $productionJob->assigned_to === (int) $user->id) {
            return true;
        }

        if ($user->hasRoleName(RoleName::WorkshopReceptionist) && ! $user->can('branches.view_all')) {
            return false;
        }

        return $this->sameBranch($user, $productionJob);
    }

    public function update(User $user, ProductionJob $productionJob): bool
    {
        if (! $user->can('production.manage') && ! $user->can('orders.manage')) {
            return false;
        }

        if ((int) $productionJob->assigned_to === (int) $user->id) {
            return true;
        }

        if ($user->hasRoleName(RoleName::WorkshopReceptionist) && ! $user->can('branches.view_all')) {
            return (int) $productionJob->assigned_to === (int) $user->id;
        }

        if ($this->sameBranch($user, $productionJob)) {
            return true;
        }

        // Office receptionist/manager can assign workshop staff on jobs for their office orders.
        $order = $productionJob->order()->withoutGlobalScopes()->first();

        return $order !== null && $this->sameBranch($user, $order);
    }

    public function advance(User $user, ProductionJob $productionJob): bool
    {
        if (! $user->can('production.manage')) {
            return false;
        }

        if ((int) $productionJob->assigned_to === (int) $user->id) {
            return true;
        }

        if ($user->hasRoleName(RoleName::WorkshopReceptionist) && ! $user->can('branches.view_all')) {
            return false;
        }

        return $this->sameBranch($user, $productionJob);
    }
}
