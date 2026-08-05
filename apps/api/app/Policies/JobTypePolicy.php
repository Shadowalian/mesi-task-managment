<?php

namespace App\Policies;

use App\Models\JobType;
use App\Models\User;

class JobTypePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('products.view') || $user->can('products.manage');
    }

    public function view(User $user, JobType $jobType): bool
    {
        return $user->can('products.view') || $user->can('products.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('products.manage');
    }

    public function update(User $user, JobType $jobType): bool
    {
        return $user->can('products.manage');
    }

    public function delete(User $user, JobType $jobType): bool
    {
        return $user->can('products.manage');
    }
}
