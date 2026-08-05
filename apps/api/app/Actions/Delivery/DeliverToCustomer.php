<?php

namespace App\Actions\Delivery;

use App\Enums\DeliveryStatus;
use App\Enums\OrderStatus;
use App\Models\Delivery;
use App\Models\User;
use App\Services\Audit\ActivityLogger;
use App\StateMachines\DeliveryStateMachine;
use App\Actions\Orders\TransitionOrderStatus;
use Illuminate\Support\Facades\DB;

class DeliverToCustomer
{
    public function __construct(
        private readonly DeliveryStateMachine $deliveryStateMachine,
        private readonly TransitionOrderStatus $transitionOrderStatus,
        private readonly ActivityLogger $activityLogger,
    ) {}

    public function execute(
        Delivery $delivery,
        User $actor,
        ?string $recipientName = null,
        ?string $signaturePath = null,
    ): Delivery {
        return DB::transaction(function () use ($delivery, $actor, $recipientName, $signaturePath): Delivery {
            $delivery = Delivery::query()->lockForUpdate()->findOrFail($delivery->getKey());

            $this->deliveryStateMachine->assertTransition(
                $delivery->status,
                DeliveryStatus::Delivered,
            );

            $delivery->update([
                'status' => DeliveryStatus::Delivered,
                'recipient_name' => $recipientName ?? $delivery->recipient_name,
                'signature_path' => $signaturePath ?? $delivery->signature_path,
                'delivered_at' => now(),
            ]);

            $order = $delivery->order;

            if ($order !== null && $order->status === OrderStatus::ReadyForPickup) {
                $this->transitionOrderStatus->execute(
                    order: $order,
                    to: OrderStatus::Delivered,
                    changedBy: $actor,
                    reason: 'Delivery completed.',
                );
            }

            $this->activityLogger->log(
                subject: $delivery,
                event: 'delivery.completed',
                properties: [
                    'order_id' => $delivery->order_id,
                    'recipient_name' => $recipientName,
                ],
                description: 'Delivery marked as delivered.',
                causer: $actor,
            );

            return $delivery->fresh();
        });
    }
}
