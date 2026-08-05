<?php

namespace App\Policies;

use App\Enums\RoleName;
use App\Models\DesignRequest;
use App\Models\DesignVersion;
use App\Models\User;

class DesignVersionPolicy
{
    public function view(User $user, DesignVersion $designVersion): bool
    {
        $designRequest = $designVersion->designRequest()->withoutGlobalScopes()->first();

        if ($designRequest !== null && (int) $designRequest->assigned_designer_id === (int) $user->id) {
            return true;
        }

        return $user->can('design_requests.view') || $user->can('design_requests.manage');
    }

    public function create(User $user, DesignVersion $designVersion): bool
    {
        if (! $user->can('design_versions.manage')) {
            return false;
        }

        if ($user->can('branches.view_all') || $user->hasRoleName(RoleName::Manager) || $user->hasRoleName(RoleName::SuperAdmin)) {
            return true;
        }

        $requestId = $designVersion->design_request_id;

        if ($requestId === null) {
            return false;
        }

        $designRequest = DesignRequest::query()->withoutGlobalScopes()->find($requestId);

        return $designRequest !== null
            && (int) $designRequest->assigned_designer_id === (int) $user->id;
    }

    public function review(User $user, DesignVersion $designVersion): bool
    {
        return $user->can('design_versions.review');
    }
}
