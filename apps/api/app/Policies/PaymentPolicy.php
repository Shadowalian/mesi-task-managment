<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchAccess;

class PaymentPolicy
{
    use ChecksBranchAccess;

    public function viewAny(User $user): bool
    {
        return $user->can('payments.view') || $user->can('payments.manage');
    }

    public function view(User $user, Payment $payment): bool
    {
        return ($user->can('payments.view') || $user->can('payments.manage')) && $this->sameBranch($user, $payment);
    }

    public function create(User $user): bool
    {
        return $user->can('payments.manage');
    }
}
