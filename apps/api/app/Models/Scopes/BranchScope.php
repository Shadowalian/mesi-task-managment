<?php

namespace App\Models\Scopes;

use App\Enums\RoleName;
use App\Models\DesignRequest;
use App\Models\Order;
use App\Models\ProductionJob;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class BranchScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $user = Auth::user();

        if ($user === null) {
            return;
        }

        if ($user->can('branches.view_all')) {
            return;
        }

        $branchIds = $user->accessibleBranchIds();

        if ($branchIds === []) {
            return;
        }

        $table = $model->getTable();

        // Designers only see design requests assigned to them.
        if ($model instanceof DesignRequest && $user->hasRole(RoleName::Designer->value)) {
            $builder->where($table.'.assigned_designer_id', $user->id);

            return;
        }

        // Designers only see orders they are assigned to design.
        if ($model instanceof Order && $user->hasRole(RoleName::Designer->value)) {
            $builder->whereHas('designRequests', function (Builder $dq) use ($user): void {
                $dq->withoutGlobalScopes()->where('assigned_designer_id', $user->id);
            });

            return;
        }

        // Workshop only sees production jobs assigned to them.
        if ($model instanceof ProductionJob && $user->hasRole(RoleName::WorkshopReceptionist->value)) {
            $builder->where($table.'.assigned_to', $user->id);

            return;
        }

        // Workshop only sees orders whose production jobs are assigned to them.
        if ($model instanceof Order && $user->hasRole(RoleName::WorkshopReceptionist->value)) {
            $builder->whereHas('productionJobs', function (Builder $pq) use ($user): void {
                $pq->withoutGlobalScopes()->where('assigned_to', $user->id);
            });

            return;
        }

        $builder->whereIn($table.'.branch_id', $branchIds);
    }
}
