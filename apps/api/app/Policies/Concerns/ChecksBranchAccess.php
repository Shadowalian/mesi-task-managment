<?php

namespace App\Policies\Concerns;

use App\Models\Order;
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

    /**
     * Desk ownership for receptionist workflow (designer assign, approve, workshop send).
     * The assigned receptionist runs day-to-day; managers / head office can always oversee
     * and intervene so they can still see and move the job.
     */
    protected function canRunOrderDesk(User $user, ?Order $order): bool
    {
        if ($order === null) {
            return false;
        }

        if ($user->can('branches.view_all')) {
            return true;
        }

        if ($order->assigned_receptionist_id !== null) {
            return (int) $order->assigned_receptionist_id === (int) $user->id;
        }

        return $this->sameBranch($user, $order);
    }
}
