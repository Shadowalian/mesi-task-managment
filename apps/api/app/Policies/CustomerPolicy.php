<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchAccess;

class CustomerPolicy
{
    use ChecksBranchAccess;

    public function viewAny(User $user): bool
    {
        return $user->can('customers.view') || $user->can('customers.manage');
    }

    public function view(User $user, Customer $customer): bool
    {
        return ($user->can('customers.view') || $user->can('customers.manage')) && $this->sameBranch($user, $customer);
    }

    public function create(User $user): bool
    {
        return $user->can('customers.manage');
    }

    public function update(User $user, Customer $customer): bool
    {
        return $user->can('customers.manage') && $this->sameBranch($user, $customer);
    }

    public function delete(User $user, Customer $customer): bool
    {
        return $user->can('customers.manage') && $this->sameBranch($user, $customer);
    }
}
