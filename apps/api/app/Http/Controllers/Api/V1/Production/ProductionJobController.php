<?php

namespace App\Http\Controllers\Api\V1\Production;

use App\Actions\Production\GenerateProductionJobs;
use App\Http\Controllers\Controller;
use App\Http\Resources\ProductionJobResource;
use App\Models\Order;
use App\Models\ProductionJob;
use Illuminate\Http\Request;

class ProductionJobController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', ProductionJob::class);

        $user = $request->user();

        $jobs = ProductionJob::query()
            ->with(['order.customer', 'orderItem.product', 'assignee', 'machine'])
            ->when($request->filled('branch_id'), fn ($q) => $q->where('branch_id', $request->integer('branch_id')))
            ->when($request->filled('order_id'), fn ($q) => $q->where('order_id', $request->integer('order_id')))
            ->when($request->filled('current_stage'), fn ($q) => $q->where('current_stage', $request->string('current_stage')->toString()))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->when($request->filled('machine_id'), fn ($q) => $q->where('machine_id', $request->integer('machine_id')))
            ->when(
                $user !== null
                    && $user->hasRole('workshop_receptionist')
                    && ! $user->can('branches.view_all'),
                fn ($q) => $q->where('assigned_to', $user->id),
                fn ($q) => $q->when(
                    $request->filled('assigned_to'),
                    fn ($inner) => $inner->where('assigned_to', $request->integer('assigned_to')),
                ),
            )
            ->orderByDesc('priority')
            ->orderBy('scheduled_start')
            ->paginate($request->integer('per_page', 30));

        return ProductionJobResource::collection($jobs);
    }

    public function show(ProductionJob $productionJob)
    {
        $this->authorize('view', $productionJob);

        return ProductionJobResource::make($productionJob->load([
            'order.customer',
            'order.attachments' => fn ($q) => $q->withoutGlobalScopes()->with('uploader'),
            'order.designRequests' => fn ($q) => $q->withoutGlobalScopes()->with([
                'assignedDesigner',
                'versions' => fn ($vq) => $vq->orderByDesc('version_number'),
            ]),
            'orderItem.product',
            'assignee',
            'machine',
            'stageEvents.operator',
        ]));
    }

    public function update(Request $request, ProductionJob $productionJob)
    {
        $this->authorize('update', $productionJob);

        $data = $request->validate([
            'assigned_to' => ['nullable', 'exists:users,id'],
            'machine_id' => ['nullable', 'exists:machines,id'],
            'scheduled_start' => ['nullable', 'date'],
            'scheduled_end' => ['nullable', 'date'],
            'priority' => ['sometimes', 'string', 'in:low,normal,high,urgent'],
        ]);

        $productionJob->update($data);

        return ProductionJobResource::make($productionJob->fresh(['assignee', 'machine']));
    }

    public function generate(Request $request, Order $order, GenerateProductionJobs $generateProductionJobs)
    {
        $this->authorize('update', $order);

        $jobs = $generateProductionJobs->execute($order, $request->user());

        return ProductionJobResource::collection($jobs->load(['orderItem.product', 'machine']))
            ->response()
            ->setStatusCode(201);
    }

    public function schedule(Request $request, ProductionJob $productionJob)
    {
        $this->authorize('update', $productionJob);

        $data = $request->validate([
            'machine_id' => ['nullable', 'exists:machines,id'],
            'scheduled_start' => ['nullable', 'date'],
            'scheduled_end' => ['nullable', 'date', 'after_or_equal:scheduled_start'],
        ]);

        $productionJob->update([
            ...$data,
            'current_stage' => \App\Enums\ProductionStage::Scheduled,
        ]);

        return ProductionJobResource::make($productionJob->fresh(['machine', 'assignee']));
    }

    public function assign(Request $request, ProductionJob $productionJob)
    {
        $this->authorize('update', $productionJob);

        $data = $request->validate([
            'assigned_to' => ['required', 'exists:users,id'],
            'machine_id' => ['nullable', 'exists:machines,id'],
        ]);

        $productionJob->update($data);

        return ProductionJobResource::make($productionJob->fresh(['assignee', 'machine']));
    }
}
