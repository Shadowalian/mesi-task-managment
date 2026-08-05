<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchAccess;

class InvoicePolicy
{
    use ChecksBranchAccess;

    public function viewAny(User $user): bool
    {
        return $user->can('invoices.view') || $user->can('invoices.manage');
    }

    public function view(User $user, Invoice $invoice): bool
    {
        return ($user->can('invoices.view') || $user->can('invoices.manage')) && $this->sameBranch($user, $invoice);
    }

    public function create(User $user): bool
    {
        return $user->can('invoices.manage');
    }

    public function update(User $user, Invoice $invoice): bool
    {
        return $user->can('invoices.manage') && $this->sameBranch($user, $invoice);
    }
}
