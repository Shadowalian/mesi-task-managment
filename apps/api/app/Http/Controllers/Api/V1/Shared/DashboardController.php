<?php

namespace App\Http\Controllers\Api\V1\Shared;

use App\Enums\DesignRequestStatus;
use App\Enums\OrderStatus;
use App\Enums\ProductionJobStatus;
use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Models\DesignRequest;
use App\Models\Order;
use App\Models\ProductionJob;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $today = Carbon::today();

        $closed = [
            OrderStatus::Completed->value,
            OrderStatus::Cancelled->value,
            OrderStatus::Delivered->value,
        ];

        $openStatuses = array_values(array_diff(
            array_map(fn (OrderStatus $s) => $s->value, OrderStatus::cases()),
            $closed
        ));

        $todayStr = $today->toDateString();
        $tomorrowStr = $today->copy()->addDay()->toDateString();

        // Plain range comparisons (not whereDate) so the DB can use indexes.
        $overdueBase = Order::query()
            ->whereNotNull('due_date')
            ->where('due_date', '<', $todayStr)
            ->whereIn('status', $openStatuses);

        // Count + total days late only need the due dates — don't hydrate every order.
        $overdueDueDates = (clone $overdueBase)->pluck('due_date');
        $overdueCount = $overdueDueDates->count();
        $overdueTotalDays = (int) $overdueDueDates->sum(
            fn ($due) => (int) Carbon::parse($due)->startOfDay()->diffInDays($today)
        );

        $overdueOrders = (clone $overdueBase)
            ->with(['customer:id,name'])
            ->orderBy('due_date')
            ->limit(10)
            ->get(['id', 'number', 'due_date', 'status', 'customer_id']);

        $overdueJobs = $overdueOrders->map(function (Order $order) use ($today) {
            $due = Carbon::parse($order->due_date)->startOfDay();
            $daysLate = (int) $due->diffInDays($today);

            return [
                'id' => $order->id,
                'number' => $order->number,
                'due_date' => $due->toDateString(),
                'days_late' => $daysLate,
                'status' => $order->status->value,
                'customer_name' => $order->customer?->name,
            ];
        })->values();

        $upcoming = Order::query()
            ->with(['customer:id,name'])
            ->whereNotNull('due_date')
            ->where('due_date', '>=', $todayStr)
            ->whereIn('status', $openStatuses)
            ->orderBy('due_date')
            ->limit(8)
            ->get(['id', 'number', 'due_date', 'status', 'customer_id'])
            ->map(function (Order $order) use ($today) {
                $due = Carbon::parse($order->due_date)->startOfDay();

                return [
                    'id' => $order->id,
                    'number' => $order->number,
                    'due_date' => $due->toDateString(),
                    'days_until' => (int) $today->diffInDays($due),
                    'status' => $order->status->value,
                    'customer_name' => $order->customer?->name,
                ];
            })
            ->values();

        $focus = $this->dashboardFocus($user);

        // One grouped query feeds by-status, total and active counts.
        $ordersByStatus = Order::query()
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $data = [
            'focus' => $focus,
            'orders_by_status' => $ordersByStatus,
            'orders_total' => (int) $ordersByStatus->sum(),
            'orders_active' => (int) $ordersByStatus->only($openStatuses)->sum(),
            'orders_overdue' => $overdueCount,
            'overdue_total_days' => $overdueTotalDays,
            'overdue_oldest_due_date' => $overdueJobs->first()['due_date'] ?? null,
            'overdue_jobs' => $overdueJobs->all(),
            'upcoming_due' => $upcoming->all(),
            'next_due_date' => $upcoming->first()['due_date'] ?? null,
        ];

        if ($focus === 'manager' || $focus === 'receptionist' || $user->can('orders.manage')) {
            $advancesToday = Order::query()
                ->with(['customer:id,name'])
                ->where('paid_amount', '>', 0)
                ->where('updated_at', '>=', $todayStr)
                ->where('updated_at', '<', $tomorrowStr)
                ->orderByDesc('updated_at')
                ->limit(10)
                ->get(['id', 'number', 'currency', 'total', 'paid_amount', 'customer_id', 'updated_at']);

            // Three aggregates in a single pass instead of three queries.
            $advanceStats = Order::query()
                ->selectRaw('COALESCE(SUM(paid_amount), 0) AS total_paid')
                ->selectRaw('SUM(CASE WHEN paid_amount > 0 THEN 1 ELSE 0 END) AS jobs_with_advance')
                ->selectRaw(
                    'COALESCE(SUM(CASE WHEN paid_amount > 0 AND updated_at >= ? AND updated_at < ? THEN paid_amount ELSE 0 END), 0) AS today_total',
                    [$todayStr, $tomorrowStr],
                )
                ->toBase()
                ->first();

            $data['advances_total_paid'] = (float) ($advanceStats->total_paid ?? 0);
            $data['advances_today_total'] = (float) ($advanceStats->today_total ?? 0);
            $data['jobs_with_advance'] = (int) ($advanceStats->jobs_with_advance ?? 0);
            $data['recent_advances'] = $advancesToday->map(fn (Order $order) => [
                'id' => $order->id,
                'number' => $order->number,
                'customer_name' => $order->customer?->name,
                'currency' => $order->currency,
                'total' => (float) $order->total,
                'paid_amount' => (float) $order->paid_amount,
                'balance_due' => round(max(0, (float) $order->total - (float) $order->paid_amount), 2),
                'updated_at' => optional($order->updated_at)?->toIso8601String(),
            ])->values()->all();
        }

        if ($focus === 'designer' || $user->can('design_requests.view') || $user->can('design_requests.manage')) {
            $designQuery = DesignRequest::query();

            if ($user->hasRole(RoleName::Designer->value)) {
                $designQuery->where('assigned_designer_id', $user->id);
            }

            // One grouped query instead of four counts.
            $designByStatus = $designQuery
                ->select('status', DB::raw('count(*) as total'))
                ->groupBy('status')
                ->pluck('total', 'status');
            $designCount = fn (DesignRequestStatus ...$statuses): int => (int) collect($statuses)
                ->sum(fn (DesignRequestStatus $s) => (int) ($designByStatus[$s->value] ?? 0));

            $data['design_requests_pending'] = $designCount(DesignRequestStatus::Pending);
            $data['design_requests_in_progress'] = $designCount(
                DesignRequestStatus::Assigned,
                DesignRequestStatus::InProgress,
            );
            $data['design_requests_awaiting_review'] = $designCount(DesignRequestStatus::SubmittedForReview);
            $data['design_requests_changes_requested'] = $designCount(DesignRequestStatus::ChangesRequested);
        }

        if ($focus === 'workshop' || $user->can('production.view') || $user->can('production.manage')) {
            $prodQuery = ProductionJob::query();

            if ($user->hasRole(RoleName::WorkshopReceptionist->value)) {
                $prodQuery->where('assigned_to', $user->id);
            }

            $data['production_jobs_by_stage'] = $prodQuery
                ->where('status', ProductionJobStatus::Open)
                ->select('current_stage', DB::raw('count(*) as total'))
                ->groupBy('current_stage')
                ->pluck('total', 'current_stage');
            $data['production_jobs_open'] = (int) $data['production_jobs_by_stage']->sum();
        }

        return response()->json(['data' => $data]);
    }

    private function dashboardFocus($user): string
    {
        if ($user->hasRole(RoleName::Designer->value)) {
            return 'designer';
        }

        if ($user->hasRole(RoleName::WorkshopReceptionist->value)) {
            return 'workshop';
        }

        if ($user->hasRole(RoleName::BranchReceptionist->value)) {
            return 'receptionist';
        }

        if ($user->hasRole(RoleName::Manager->value) || $user->hasRole(RoleName::SuperAdmin->value)) {
            return 'manager';
        }

        return 'default';
    }
}
