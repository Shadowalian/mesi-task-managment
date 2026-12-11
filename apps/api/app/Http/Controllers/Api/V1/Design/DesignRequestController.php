<?php

namespace App\Http\Controllers\Api\V1\Design;

use App\Actions\Orders\TransitionOrderStatus;
use App\Enums\DesignRequestStatus;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\DesignRequestResource;
use App\Models\DesignRequest;
use App\Models\Order;
use App\Models\User;
use App\Notifications\DesignAssignedNotification;
use App\Services\Audit\ActivityLogger;
use App\StateMachines\DesignRequestStateMachine;
use Illuminate\Http\Request;

class DesignRequestController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', DesignRequest::class);

        $user = $request->user();

        $designRequests = DesignRequest::query()
            ->with(['order.customer', 'orderItem.product', 'assignedDesigner', 'latestVersion'])
            ->when($request->filled('branch_id'), fn ($q) => $q->where('branch_id', $request->integer('branch_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->when($request->filled('order_id'), fn ($q) => $q->where('order_id', $request->integer('order_id')))
            ->when(
                $request->boolean('mine') || $user->hasRole('designer'),
                fn ($q) => $q->where('assigned_designer_id', $user->id),
            )
            ->when($request->filled('assigned_designer_id') && ! $user->hasRole('designer'), fn ($q) => $q->where('assigned_designer_id', $request->integer('assigned_designer_id')))
            ->orderByDesc('created_at')
            ->paginate($request->integer('per_page', 20));

        return DesignRequestResource::collection($designRequests);
    }

    public function store(Request $request)
    {
        $this->authorize('create', DesignRequest::class);

        $data = $request->validate([
            'order_id' => ['required', 'exists:orders,id'],
            'order_item_id' => ['nullable', 'exists:order_items,id'],
            'brief' => ['nullable', 'string'],
            'priority' => ['sometimes', 'string', 'in:low,normal,high,urgent'],
            'due_at' => ['nullable', 'date'],
        ]);

        $order = Order::query()->findOrFail($data['order_id']);

        $designRequest = DesignRequest::query()->create([
            'order_id' => $order->id,
            'order_item_id' => $data['order_item_id'] ?? null,
            'branch_id' => $order->branch_id,
            'requested_by' => $request->user()->id,
            'status' => DesignRequestStatus::Pending,
            'priority' => $data['priority'] ?? 'normal',
            'brief' => $data['brief'] ?? null,
            'due_at' => $data['due_at'] ?? null,
        ]);

        return DesignRequestResource::make($designRequest->load(['order', 'orderItem']))
            ->response()
            ->setStatusCode(201);
    }

    public function show(DesignRequest $designRequest)
    {
        $this->authorize('view', $designRequest);

        return DesignRequestResource::make($designRequest->load([
            'order.customer',
            'order.attachments' => fn ($q) => $q->withoutGlobalScopes()->with('uploader'),
            'orderItem.product',
            'requestedBy',
            'assignedDesigner',
            'versions.creator',
            'versions.reviewer',
        ]));
    }

    public function assign(
        Request $request,
        DesignRequest $designRequest,
        DesignRequestStateMachine $stateMachine,
        ActivityLogger $activityLogger,
    ) {
        $this->authorize('assign', $designRequest);

        $data = $request->validate([
            'assigned_designer_id' => ['required', 'exists:users,id'],
            'due_at' => ['nullable', 'date'],
        ]);

        $designer = User::query()->findOrFail($data['assigned_designer_id']);
        if (! $designer->hasRole('designer') && ! $designer->hasRole('super_admin')) {
            return response()->json([
                'message' => 'Pick a designer account.',
                'errors' => ['assigned_designer_id' => ['That user is not a designer.']],
            ], 422);
        }

        $stateMachine->assertTransition($designRequest->status, DesignRequestStatus::Assigned);

        $designRequest->update([
            'assigned_designer_id' => $designer->id,
            'status' => DesignRequestStatus::Assigned,
            'assigned_at' => now(),
            'due_at' => $data['due_at'] ?? $designRequest->due_at,
        ]);

        // Keep the parent job visible in the designer board column.
        $order = $designRequest->order()->withoutGlobalScopes()->first();
        if ($order !== null && $order->status === OrderStatus::Confirmed) {
            app(TransitionOrderStatus::class)->execute(
                order: $order,
                to: OrderStatus::WaitingDesign,
                changedBy: $request->user(),
                reason: 'Design request assigned to designer.',
            );
        }

        $activityLogger->log(
            subject: $designRequest,
            event: 'design_request.assigned',
            properties: ['assigned_designer_id' => $designer->id],
            description: 'Design request assigned.',
            causer: $request->user(),
        );

        try {
            $designer->notify(new DesignAssignedNotification(
                $designRequest->fresh() ?? $designRequest,
            ));
        } catch (\Throwable) {
            // Assignment already saved; notification must not roll it back.
        }

        return DesignRequestResource::make(
            $designRequest->fresh(['assignedDesigner'])?->load([
                'order' => fn ($q) => $q->withoutGlobalScopes(),
            ]) ?? $designRequest,
        );
    }

    public function start(
        Request $request,
        DesignRequest $designRequest,
        DesignRequestStateMachine $stateMachine,
        TransitionOrderStatus $transitionOrderStatus,
        ActivityLogger $activityLogger,
    ) {
        $this->authorize('update', $designRequest);

        $stateMachine->assertTransition($designRequest->status, DesignRequestStatus::InProgress);

        $designRequest->update(['status' => DesignRequestStatus::InProgress]);

        $order = $designRequest->order;

        if ($order !== null) {
            if ($order->status === OrderStatus::WaitingDesign) {
                $transitionOrderStatus->execute(
                    order: $order,
                    to: OrderStatus::Designing,
                    changedBy: $request->user(),
                    reason: 'Design work started.',
                );
            } elseif ($order->status === OrderStatus::RevisionRequested) {
                $transitionOrderStatus->execute(
                    order: $order,
                    to: OrderStatus::Designing,
                    changedBy: $request->user(),
                    reason: 'Designer resumed after revision request.',
                );
            }
        }

        $activityLogger->log(
            subject: $designRequest,
            event: 'design_request.started',
            description: 'Designer started working on the design request.',
            causer: $request->user(),
        );

        return DesignRequestResource::make($designRequest->fresh());
    }

    public function myQueue(Request $request)
    {
        $this->authorize('viewAny', DesignRequest::class);

        $requests = DesignRequest::query()
            ->with(['order.customer', 'orderItem.product', 'assignedDesigner'])
            ->where('assigned_designer_id', $request->user()->id)
            ->whereNotIn('status', [DesignRequestStatus::Approved, DesignRequestStatus::Cancelled])
            ->orderByDesc('priority')
            ->orderBy('due_at')
            ->paginate($request->integer('per_page', 20));

        return DesignRequestResource::collection($requests);
    }
}
