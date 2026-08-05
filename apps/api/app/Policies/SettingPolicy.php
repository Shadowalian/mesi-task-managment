<?php

namespace App\Policies;

use App\Models\Setting;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchAccess;

class SettingPolicy
{
    use ChecksBranchAccess;

    public function viewAny(User $user): bool
    {
        return $user->can('settings.view') || $user->can('settings.manage');
    }

    public function view(User $user, Setting $setting): bool
    {
        return $setting->is_public || ($user->can('settings.manage') && $this->sameBranch($user, $setting));
    }

    public function create(User $user): bool
    {
        return $user->can('settings.manage');
    }

    public function update(User $user, Setting $setting): bool
    {
        return $user->can('settings.manage') && $this->sameBranch($user, $setting);
    }

    public function delete(User $user, Setting $setting): bool
    {
        return $user->can('settings.manage') && $this->sameBranch($user, $setting);
    }
}
