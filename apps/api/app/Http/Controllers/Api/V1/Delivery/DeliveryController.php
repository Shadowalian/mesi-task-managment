<?php

namespace App\Http\Controllers\Api\V1\Delivery;

use App\Actions\Delivery\DeliverToCustomer;
use App\Enums\DeliveryStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\DeliveryResource;
use App\Models\Delivery;
use App\Models\Order;
use App\Services\Audit\ActivityLogger;
use App\StateMachines\DeliveryStateMachine;
use Illuminate\Http\Request;

class DeliveryController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Delivery::class);

        $deliveries = Delivery::query()
            ->with(['order.customer', 'fromBranch', 'toBranch', 'driver'])
            ->when($request->filled('order_id'), fn ($q) => $q->where('order_id', $request->integer('order_id')))
            ->when($request->filled('from_branch_id'), fn ($q) => $q->where('from_branch_id', $request->integer('from_branch_id')))
            ->when($request->filled('to_branch_id'), fn ($q) => $q->where('to_branch_id', $request->integer('to_branch_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->orderByDesc('created_at')
            ->paginate($request->integer('per_page', 20));

        return DeliveryResource::collection($deliveries);
    }

    public function store(Request $request)
    {
        $this->authorize('create', Delivery::class);

        $data = $request->validate([
            'order_id' => ['required', 'exists:orders,id'],
            'type' => ['required', 'string', 'in:branch_return,customer_delivery,customer_pickup'],
            'from_branch_id' => ['required', 'exists:branches,id'],
            'to_branch_id' => ['nullable', 'exists:branches,id'],
            'driver_id' => ['nullable', 'exists:users,id'],
            'courier_name' => ['nullable', 'string', 'max:150'],
            'tracking_code' => ['nullable', 'string', 'max:150'],
        ]);

        $order = Order::query()->findOrFail($data['order_id']);

        $delivery = Delivery::query()->create([
            ...$data,
            'status' => DeliveryStatus::Pending,
        ]);

        return DeliveryResource::make($delivery->load(['order', 'fromBranch', 'toBranch']))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Delivery $delivery)
    {
        $this->authorize('view', $delivery);

        return DeliveryResource::make($delivery->load(['order.customer', 'fromBranch', 'toBranch', 'driver', 'dispatchedBy', 'receivedBy']));
    }

    public function dispatch(Request $request, Delivery $delivery, DeliveryStateMachine $stateMachine, ActivityLogger $activityLogger)
    {
        $this->authorize('update', $delivery);

        $data = $request->validate([
            'driver_id' => ['nullable', 'exists:users,id'],
            'courier_name' => ['nullable', 'string', 'max:150'],
            'tracking_code' => ['nullable', 'string', 'max:150'],
        ]);

        $stateMachine->assertTransition($delivery->status, DeliveryStatus::Dispatched);

        $delivery->update([
            ...$data,
            'status' => DeliveryStatus::Dispatched,
            'dispatched_by' => $request->user()->id,
            'dispatched_at' => now(),
        ]);

        $activityLogger->log(
            subject: $delivery,
            event: 'delivery.dispatched',
            description: 'Delivery dispatched.',
            causer: $request->user(),
        );

        return DeliveryResource::make($delivery->fresh());
    }

    public function receive(Request $request, Delivery $delivery, DeliveryStateMachine $stateMachine, ActivityLogger $activityLogger)
    {
        $this->authorize('update', $delivery);

        $target = $delivery->status === DeliveryStatus::Dispatched
            ? DeliveryStatus::InTransit
            : DeliveryStatus::Received;

        $stateMachine->assertTransition($delivery->status, $target);

        $update = ['status' => $target];

        if ($target === DeliveryStatus::Received) {
            $update['received_by'] = $request->user()->id;
            $update['received_at'] = now();
        }

        $delivery->update($update);

        $activityLogger->log(
            subject: $delivery,
            event: 'delivery.received',
            description: 'Delivery received.',
            causer: $request->user(),
        );

        return DeliveryResource::make($delivery->fresh());
    }

    public function deliver(Request $request, Delivery $delivery, DeliverToCustomer $deliverToCustomer)
    {
        $this->authorize('update', $delivery);

        $data = $request->validate([
            'recipient_name' => ['nullable', 'string', 'max:150'],
            'signature_path' => ['nullable', 'string'],
        ]);

        $delivery = $deliverToCustomer->execute(
            delivery: $delivery,
            actor: $request->user(),
            recipientName: $data['recipient_name'] ?? null,
            signaturePath: $data['signature_path'] ?? null,
        );

        return DeliveryResource::make($delivery->load('order'));
    }

    public function fail(Request $request, Delivery $delivery, DeliveryStateMachine $stateMachine, ActivityLogger $activityLogger)
    {
        $this->authorize('update', $delivery);

        $data = $request->validate(['reason' => ['required', 'string']]);

        $stateMachine->assertTransition($delivery->status, DeliveryStatus::Failed);

        $delivery->update([
            'status' => DeliveryStatus::Failed,
            'failure_reason' => $data['reason'],
        ]);

        $activityLogger->log(
            subject: $delivery,
            event: 'delivery.failed',
            properties: ['reason' => $data['reason']],
            description: 'Delivery marked as failed.',
            causer: $request->user(),
        );

        return DeliveryResource::make($delivery->fresh());
    }
}
