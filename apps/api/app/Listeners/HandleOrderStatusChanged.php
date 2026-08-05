<?php

namespace App\Listeners;

use App\Actions\Orders\TransitionOrderStatus;
use App\Actions\Production\GenerateProductionJobs;
use App\Enums\DesignRequestStatus;
use App\Enums\OrderStatus;
use App\Events\OrderStatusChanged;
use App\Models\DesignRequest;
use App\Models\User;
use App\Notifications\OrderStatusChangedNotification;
use Illuminate\Support\Facades\Notification;

class HandleOrderStatusChanged
{
    public function __construct(
        private readonly TransitionOrderStatus $transitionOrderStatus,
        private readonly GenerateProductionJobs $generateProductionJobs,
    ) {}

    public function handle(OrderStatusChanged $event): void
    {
        $order = $event->order->loadMissing(['items', 'creator', 'assignedManager']);
        $actor = $event->changedBy ?? $order->creator;

        $this->notifyStakeholders($order, $event);

        if ($event->to === OrderStatus::Confirmed) {
            $this->handleConfirmed($order, $actor);
        }

        if ($event->to === OrderStatus::DesignApproved) {
            $this->handleDesignApproved($order, $actor);
        }
    }

    private function notifyStakeholders(\App\Models\Order $order, OrderStatusChanged $event): void
    {
        $recipients = collect([$order->creator, $order->assignedManager])
            ->filter()
            ->unique('id');

        if ($recipients->isEmpty()) {
            return;
        }

        Notification::send(
            $recipients,
            new OrderStatusChangedNotification(
                order: $order,
                fromStatus: $event->from?->value,
                toStatus: $event->to->value,
                reason: $event->reason,
            ),
        );
    }

    private function handleConfirmed(\App\Models\Order $order, User $actor): void
    {
        $order = $order->fresh(['items']);

        if ($order === null || $order->status !== OrderStatus::Confirmed) {
            return;
        }

        if ($order->requiresDesign()) {
            foreach ($order->items as $item) {
                if (! $item->requires_design) {
                    continue;
                }

                if ($item->designRequests()->exists()) {
                    continue;
                }

                DesignRequest::query()->create([
                    'order_id' => $order->id,
                    'order_item_id' => $item->id,
                    'branch_id' => $order->branch_id,
                    'requested_by' => $actor->id,
                    'status' => DesignRequestStatus::Pending,
                    'priority' => $order->priority,
                    'brief' => $item->description,
                ]);
            }

            $this->transitionOrderStatus->execute(
                order: $order,
                to: OrderStatus::WaitingDesign,
                changedBy: $actor,
                reason: 'Order confirmed; awaiting design.',
            );

            return;
        }

        $order = $this->transitionOrderStatus->execute(
            order: $order,
            to: OrderStatus::WaitingProduction,
            changedBy: $actor,
            reason: 'Order confirmed; queued for production.',
        );

        $this->generateProductionJobs->execute($order, $actor);
    }

    private function handleDesignApproved(\App\Models\Order $order, User $actor): void
    {
        $order = $order->fresh();

        if ($order === null || $order->status !== OrderStatus::DesignApproved) {
            return;
        }

        $order = $this->transitionOrderStatus->execute(
            order: $order,
            to: OrderStatus::WaitingProduction,
            changedBy: $actor,
            reason: 'Design approved; queued for production.',
        );

        $this->generateProductionJobs->execute($order, $actor);
    }
}
