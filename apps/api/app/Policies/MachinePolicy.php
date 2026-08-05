<?php

namespace App\Policies;

use App\Models\Machine;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchAccess;

class MachinePolicy
{
    use ChecksBranchAccess;

    public function viewAny(User $user): bool
    {
        return $user->can('machines.view') || $user->can('machines.manage');
    }

    public function view(User $user, Machine $machine): bool
    {
        return ($user->can('machines.view') || $user->can('machines.manage')) && $this->sameBranch($user, $machine);
    }

    public function create(User $user): bool
    {
        return $user->can('machines.manage');
    }

    public function update(User $user, Machine $machine): bool
    {
        return $user->can('machines.manage') && $this->sameBranch($user, $machine);
    }

    public function delete(User $user, Machine $machine): bool
    {
        return $user->can('machines.manage') && $this->sameBranch($user, $machine);
    }
}
