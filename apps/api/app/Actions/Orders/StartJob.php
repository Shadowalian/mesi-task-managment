<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * One-click start: Draft → Quotation → Pending Payment → Confirmed.
 * Listeners then route to design or workshop.
 */
class StartJob
{
    public function __construct(
        private readonly TransitionOrderStatus $transitionOrderStatus,
    ) {}

    public function execute(Order $order, User $actor, ?string $reason = null): Order
    {
        return DB::transaction(function () use ($order, $actor, $reason): Order {
            $path = [
                OrderStatus::Draft->value => OrderStatus::Quotation,
                OrderStatus::Quotation->value => OrderStatus::PendingPayment,
                OrderStatus::PendingPayment->value => OrderStatus::Confirmed,
            ];

            $current = Order::query()->withoutGlobalScopes()->lockForUpdate()->findOrFail($order->getKey());
            $note = $reason ?? 'Job started by receptionist.';

            while (isset($path[$current->status->value])) {
                $current = $this->transitionOrderStatus->execute(
                    order: $current,
                    to: $path[$current->status->value],
                    changedBy: $actor,
                    reason: $note,
                );
            }

            return $current->fresh(['customer', 'branch', 'items.product', 'designRequests']);
        });
    }
}
