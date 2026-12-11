<?php

namespace App\Policies;

use App\Enums\RoleName;
use App\Models\DesignRequest;
use App\Models\DesignVersion;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchAccess;

class DesignVersionPolicy
{
    use ChecksBranchAccess;

    public function view(User $user, DesignVersion $designVersion): bool
    {
        $designRequest = $designVersion->designRequest()->withoutGlobalScopes()->first();

        if ($designRequest !== null && (int) $designRequest->assigned_designer_id === (int) $user->id) {
            return true;
        }

        if ($user->can('branches.view_all')) {
            return true;
        }

        $order = $designRequest?->order()->withoutGlobalScopes()->first();

        // Workshop assignees must open the approved artwork to produce the job.
        if ($user->hasRoleName(RoleName::WorkshopReceptionist) && $order !== null) {
            return $order->productionJobs()
                ->withoutGlobalScopes()
                ->where('assigned_to', $user->id)
                ->exists();
        }

        if (! $user->can('design_requests.view') && ! $user->can('design_requests.manage') && ! $user->can('design_versions.review')) {
            return false;
        }

        return $this->canRunOrderDesk($user, $order);
    }

    public function create(User $user, DesignVersion $designVersion): bool
    {
        if (! $user->can('design_versions.manage')) {
            return false;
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
        if (! $user->can('design_versions.review')) {
            return false;
        }

        $designRequest = $designVersion->designRequest()->withoutGlobalScopes()->first();
        $order = $designRequest?->order()->withoutGlobalScopes()->first();

        return $this->canRunOrderDesk($user, $order);
    }
}
