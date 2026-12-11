<?php

namespace App\Models\Scopes;

use App\Enums\RoleName;
use App\Models\Attachment;
use App\Models\DesignRequest;
use App\Models\Order;
use App\Models\ProductionJob;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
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

        // Designers can open client files on jobs assigned to them (files live on office branch).
        if ($model instanceof Attachment && $user->hasRole(RoleName::Designer->value)) {
            $builder->where(function (Builder $q) use ($user, $table, $branchIds): void {
                if ($branchIds !== []) {
                    $q->whereIn($table.'.branch_id', $branchIds);
                }
                $q->orWhereHasMorph('attachable', [Order::class], function (Builder $oq) use ($user): void {
                    $oq->withoutGlobalScopes()->whereHas('designRequests', function (Builder $dq) use ($user): void {
                        $dq->withoutGlobalScopes()->where('assigned_designer_id', $user->id);
                    });
                });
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

        // Workshop can open attachments on orders assigned to them (files live on office branch).
        if ($model instanceof Attachment && $user->hasRole(RoleName::WorkshopReceptionist->value)) {
            $builder->where(function (Builder $q) use ($user, $table, $branchIds): void {
                if ($branchIds !== []) {
                    $q->whereIn($table.'.branch_id', $branchIds);
                }
                $q->orWhereHasMorph('attachable', [Order::class], function (Builder $oq) use ($user): void {
                    $oq->withoutGlobalScopes()->whereHas('productionJobs', function (Builder $pq) use ($user): void {
                        $pq->withoutGlobalScopes()->where('assigned_to', $user->id);
                    });
                });
            });

            return;
        }

        // Branch receptionists: inbox is jobs handed to them (or they created for themselves).
        if ($user->hasRole(RoleName::BranchReceptionist->value)) {
            if ($model instanceof Order) {
                $builder->where($table.'.assigned_receptionist_id', $user->id);

                return;
            }

            if ($model instanceof DesignRequest || $model instanceof ProductionJob) {
                $builder->whereHas('order', function (Builder $oq) use ($user): void {
                    $oq->withoutGlobalScopes()->where('assigned_receptionist_id', $user->id);
                });

                return;
            }

            if ($model instanceof Attachment) {
                $builder->whereHasMorph('attachable', [Order::class], function (Builder $oq) use ($user): void {
                    $oq->withoutGlobalScopes()->where('assigned_receptionist_id', $user->id);
                });

                return;
            }
        }

        // Fail closed: a non-global user with no branch must not see every branch's data.
        if ($branchIds === []) {
            $builder->whereRaw('1 = 0');

            return;
        }

        $builder->whereIn($table.'.branch_id', $branchIds);
    }
}
