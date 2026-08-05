<?php

namespace App\Policies;

use App\Models\Delivery;
use App\Models\User;

class DeliveryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('deliveries.view') || $user->can('deliveries.manage');
    }

    public function view(User $user, Delivery $delivery): bool
    {
        return $user->can('deliveries.view') || $user->can('deliveries.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('deliveries.manage');
    }

    public function update(User $user, Delivery $delivery): bool
    {
        return $user->can('deliveries.manage');
    }
}
