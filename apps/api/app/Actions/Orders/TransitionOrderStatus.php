<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Events\OrderStatusChanged;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\User;
use App\Services\Audit\ActivityLogger;
use App\StateMachines\OrderStateMachine;
use Illuminate\Support\Facades\DB;

class TransitionOrderStatus
{
    public function __construct(
        private readonly OrderStateMachine $stateMachine,
        private readonly ActivityLogger $activityLogger,
    ) {}

    public function execute(
        Order $order,
        OrderStatus $to,
        User $changedBy,
        ?string $reason = null,
        array $meta = [],
    ): Order {
        return DB::transaction(function () use ($order, $to, $changedBy, $reason, $meta): Order {
            // Ignore BranchScope: designers/workshop only see a subset of orders,
            // but status transitions still need the locked row.
            $order = Order::query()->withoutGlobalScopes()->lockForUpdate()->findOrFail($order->getKey());

            $from = $order->status;

            if ($from === $to) {
                return $order;
            }

            $this->stateMachine->assertTransition($from, $to);

            $order->status = $to;

            if ($to === OrderStatus::Completed) {
                $order->completed_at = now();
            }

            if ($to === OrderStatus::Delivered) {
                $order->delivered_at = now();
            }

            if ($to === OrderStatus::Cancelled) {
                $order->cancel_reason = $reason;
            }

            $order->save();

            OrderStatusHistory::query()->create([
                'order_id' => $order->getKey(),
                'from_status' => $from?->value,
                'to_status' => $to->value,
                'changed_by' => $changedBy->getKey(),
                'reason' => $reason,
                'meta' => $meta ?: null,
                'created_at' => now(),
            ]);

            $this->activityLogger->log(
                subject: $order,
                event: 'order.status_changed',
                properties: [
                    'from' => $from?->value,
                    'to' => $to->value,
                    'reason' => $reason,
                    'meta' => $meta,
                ],
                description: "Order status changed from {$from?->label()} to {$to->label()}.",
                causer: $changedBy,
            );

            OrderStatusChanged::dispatch($order->fresh(), $from, $to, $changedBy, $reason);

            return $order->fresh();
        });
    }
}
