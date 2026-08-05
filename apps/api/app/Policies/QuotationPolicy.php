<?php

namespace App\Policies;

use App\Models\Quotation;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchAccess;

class QuotationPolicy
{
    use ChecksBranchAccess;

    public function viewAny(User $user): bool
    {
        return $user->can('quotations.view') || $user->can('quotations.manage');
    }

    public function view(User $user, Quotation $quotation): bool
    {
        return ($user->can('quotations.view') || $user->can('quotations.manage')) && $this->sameBranch($user, $quotation);
    }

    public function create(User $user): bool
    {
        return $user->can('quotations.manage');
    }

    public function update(User $user, Quotation $quotation): bool
    {
        return $user->can('quotations.manage') && $this->sameBranch($user, $quotation);
    }

    public function delete(User $user, Quotation $quotation): bool
    {
        return $user->can('quotations.manage') && $this->sameBranch($user, $quotation);
    }
}
