<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchAccess;

class OrderPolicy
{
    use ChecksBranchAccess;

    public function viewAny(User $user): bool
    {
        return $user->can('orders.view') || $user->can('orders.manage');
    }

    public function view(User $user, Order $order): bool
    {
        if (! $user->can('orders.view') && ! $user->can('orders.manage')) {
            return false;
        }

        if ($this->sameBranch($user, $order)) {
            return true;
        }

        return $this->isAssignedWorker($user, $order);
    }

    public function create(User $user): bool
    {
        return $user->can('orders.manage');
    }

    public function update(User $user, Order $order): bool
    {
        return $user->can('orders.manage') && $this->sameBranch($user, $order);
    }

    public function delete(User $user, Order $order): bool
    {
        return $user->can('orders.manage') && $this->sameBranch($user, $order);
    }

    public function transition(User $user, Order $order): bool
    {
        if (! $user->can('orders.transition')) {
            return false;
        }

        if ($this->sameBranch($user, $order)) {
            return true;
        }

        return $this->isAssignedWorker($user, $order);
    }

    private function isAssignedWorker(User $user, Order $order): bool
    {
        $isDesigner = $order->designRequests()
            ->withoutGlobalScopes()
            ->where('assigned_designer_id', $user->id)
            ->exists();

        if ($isDesigner) {
            return true;
        }

        return $order->productionJobs()
            ->withoutGlobalScopes()
            ->where('assigned_to', $user->id)
            ->exists();
    }
}
