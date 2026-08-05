<?php

namespace App\Http\Controllers\Api\V1\Reports;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\DesignRequest;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\ProductionJob;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function sales(Request $request)
    {
        $this->authorizeReport($request);

        $from = $request->date('from') ?? now()->startOfMonth();
        $to = $request->date('to') ?? now();

        $query = Invoice::query()
            ->whereBetween('issued_at', [$from, $to])
            ->when($request->filled('branch_id'), fn ($q) => $q->where('branch_id', $request->integer('branch_id')));

        return response()->json([
            'data' => [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'invoice_count' => (clone $query)->count(),
                'total_billed' => (float) (clone $query)->sum('total'),
                'total_collected' => (float) (clone $query)->sum('paid_amount'),
                'outstanding' => (float) (clone $query)->sum('balance'),
                'by_branch' => (clone $query)
                    ->select('branch_id', DB::raw('SUM(total) as total_billed'), DB::raw('SUM(paid_amount) as total_collected'))
                    ->groupBy('branch_id')
                    ->get()
                    ->map(fn ($row) => [
                        'branch_id' => $row->branch_id,
                        'total_billed' => (float) $row->total_billed,
                        'total_collected' => (float) $row->total_collected,
                    ]),
            ],
        ]);
    }

    public function production(Request $request)
    {
        $this->authorizeReport($request);

        $query = ProductionJob::query()
            ->when($request->filled('branch_id'), fn ($q) => $q->where('branch_id', $request->integer('branch_id')));

        return response()->json([
            'data' => [
                'jobs_total' => (clone $query)->count(),
                'jobs_open' => (clone $query)->where('status', 'open')->count(),
                'jobs_completed' => (clone $query)->where('status', 'completed')->count(),
                'by_stage' => (clone $query)
                    ->select('current_stage', DB::raw('count(*) as total'))
                    ->groupBy('current_stage')
                    ->pluck('total', 'current_stage'),
            ],
        ]);
    }

    public function designerWorkload(Request $request)
    {
        $this->authorizeReport($request);

        $data = DesignRequest::query()
            ->select('assigned_designer_id', 'status', DB::raw('count(*) as total'))
            ->whereNotNull('assigned_designer_id')
            ->when($request->filled('branch_id'), fn ($q) => $q->where('branch_id', $request->integer('branch_id')))
            ->groupBy('assigned_designer_id', 'status')
            ->with('assignedDesigner:id,name,email')
            ->get()
            ->groupBy('assigned_designer_id');

        return response()->json(['data' => $data]);
    }

    public function branchComparison(Request $request)
    {
        $this->authorizeReport($request);

        $branches = Branch::query()->where('is_active', true)->orderBy('name')->get();

        $data = $branches->map(function (Branch $branch) {
            return [
                'branch_id' => $branch->id,
                'branch_code' => $branch->code,
                'branch_name' => $branch->name,
                'orders_total' => Order::query()->where('branch_id', $branch->id)->count(),
                'orders_active' => Order::query()
                    ->where('branch_id', $branch->id)
                    ->whereNotIn('status', ['completed', 'cancelled'])
                    ->count(),
                'revenue_collected' => (float) Invoice::query()
                    ->where('branch_id', $branch->id)
                    ->sum('paid_amount'),
                'production_jobs_open' => ProductionJob::query()
                    ->where('branch_id', $branch->id)
                    ->where('status', 'open')
                    ->count(),
            ];
        });

        return response()->json(['data' => $data]);
    }

    public function export(Request $request, string $type): StreamedResponse
    {
        $this->authorizeReport($request);

        $filename = "report-{$type}-".now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($type, $request): void {
            $handle = fopen('php://output', 'w');

            match ($type) {
                'sales' => $this->exportSales($handle, $request),
                'production' => $this->exportProduction($handle, $request),
                'branch-comparison' => $this->exportBranchComparison($handle),
                default => fputcsv($handle, ['error' => 'Unknown report type']),
            };

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }

    private function authorizeReport(Request $request): void
    {
        abort_unless(
            $request->user()->can('reports.view') || $request->user()->can('reports.export'),
            403,
        );
    }

    /** @param resource $handle */
    private function exportSales($handle, Request $request): void
    {
        fputcsv($handle, ['number', 'branch_id', 'total', 'paid_amount', 'balance', 'issued_at']);

        Invoice::query()
            ->when($request->filled('branch_id'), fn ($q) => $q->where('branch_id', $request->integer('branch_id')))
            ->orderByDesc('issued_at')
            ->chunk(200, function ($invoices) use ($handle): void {
                foreach ($invoices as $invoice) {
                    fputcsv($handle, [
                        $invoice->number,
                        $invoice->branch_id,
                        $invoice->total,
                        $invoice->paid_amount,
                        $invoice->balance,
                        $invoice->issued_at,
                    ]);
                }
            });
    }

    /** @param resource $handle */
    private function exportProduction($handle, Request $request): void
    {
        fputcsv($handle, ['number', 'order_id', 'branch_id', 'current_stage', 'status', 'qty_planned', 'qty_done']);

        ProductionJob::query()
            ->when($request->filled('branch_id'), fn ($q) => $q->where('branch_id', $request->integer('branch_id')))
            ->orderByDesc('created_at')
            ->chunk(200, function ($jobs) use ($handle): void {
                foreach ($jobs as $job) {
                    fputcsv($handle, [
                        $job->number,
                        $job->order_id,
                        $job->branch_id,
                        $job->current_stage?->value ?? $job->current_stage,
                        $job->status?->value ?? $job->status,
                        $job->qty_planned,
                        $job->qty_done,
                    ]);
                }
            });
    }

    /** @param resource $handle */
    private function exportBranchComparison($handle): void
    {
        fputcsv($handle, ['branch_code', 'branch_name', 'orders_total', 'orders_active', 'revenue_collected', 'production_jobs_open']);

        Branch::query()->where('is_active', true)->orderBy('name')->each(function (Branch $branch) use ($handle): void {
            fputcsv($handle, [
                $branch->code,
                $branch->name,
                Order::query()->where('branch_id', $branch->id)->count(),
                Order::query()->where('branch_id', $branch->id)->whereNotIn('status', ['completed', 'cancelled'])->count(),
                Invoice::query()->where('branch_id', $branch->id)->sum('paid_amount'),
                ProductionJob::query()->where('branch_id', $branch->id)->where('status', 'open')->count(),
            ]);
        });
    }
}
