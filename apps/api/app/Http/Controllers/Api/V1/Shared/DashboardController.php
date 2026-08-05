<?php

namespace App\Http\Controllers\Api\V1\Shared;

use App\Enums\DesignRequestStatus;
use App\Enums\OrderStatus;
use App\Enums\ProductionJobStatus;
use App\Http\Controllers\Controller;
use App\Models\DesignRequest;
use App\Models\Order;
use App\Models\ProductionJob;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();

        $data = [
            'orders_by_status' => Order::query()
                ->select('status', DB::raw('count(*) as total'))
                ->groupBy('status')
                ->pluck('total', 'status'),
            'orders_total' => Order::query()->count(),
            'orders_active' => Order::query()->whereNotIn('status', [OrderStatus::Completed->value, OrderStatus::Cancelled->value])->count(),
            'orders_overdue' => Order::query()
                ->whereNotNull('due_date')
                ->whereDate('due_date', '<', now())
                ->whereNotIn('status', [OrderStatus::Completed->value, OrderStatus::Cancelled->value, OrderStatus::Delivered->value])
                ->count(),
        ];

        if ($user->can('design_requests.view') || $user->can('design_requests.manage') || $user->hasRole('designer')) {
            $designQuery = DesignRequest::query();

            if ($user->hasRole('designer')) {
                $designQuery->where('assigned_designer_id', $user->id);
            }

            $data['design_requests_pending'] = (clone $designQuery)->where('status', DesignRequestStatus::Pending)->count();
            $data['design_requests_in_progress'] = (clone $designQuery)->whereIn('status', [
                DesignRequestStatus::Assigned, DesignRequestStatus::InProgress, DesignRequestStatus::ChangesRequested,
            ])->count();
            $data['design_requests_awaiting_review'] = (clone $designQuery)->where('status', DesignRequestStatus::SubmittedForReview)->count();
        }

        if ($user->can('production.view') || $user->can('production.manage')) {
            $data['production_jobs_open'] = ProductionJob::query()->where('status', ProductionJobStatus::Open)->count();
            $data['production_jobs_by_stage'] = ProductionJob::query()
                ->where('status', ProductionJobStatus::Open)
                ->select('current_stage', DB::raw('count(*) as total'))
                ->groupBy('current_stage')
                ->pluck('total', 'current_stage');
        }

        return response()->json(['data' => $data]);
    }
}
