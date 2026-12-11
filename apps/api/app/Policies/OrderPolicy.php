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

        if ($user->can('branches.view_all')) {
            return true;
        }

        if ($this->isAssignedReceptionist($user, $order)) {
            return true;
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
        if (! $user->can('orders.manage')) {
            return false;
        }

        // Managers may always reassign follow-up / edit metadata.
        if ($user->can('branches.view_all')) {
            return true;
        }

        return $this->canRunOrderDesk($user, $order);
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

        // Workshop assignees can still advance their production path via isAssignedWorker.
        if ($this->isAssignedWorker($user, $order) && ! $user->hasRole('branch_receptionist') && ! $user->hasRole('manager')) {
            return true;
        }

        return $this->canRunOrderDesk($user, $order);
    }

    private function isAssignedReceptionist(User $user, Order $order): bool
    {
        return $order->assigned_receptionist_id !== null
            && (int) $order->assigned_receptionist_id === (int) $user->id;
    }

    private function isAssignedWorker(User $user, Order $order): bool
    {
        if ($this->isAssignedReceptionist($user, $order)) {
            return true;
        }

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
