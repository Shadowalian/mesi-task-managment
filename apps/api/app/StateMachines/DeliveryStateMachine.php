<?php

namespace App\StateMachines;

use App\Enums\DeliveryStatus;

class DeliveryStateMachine extends StateMachine
{
    /** @var array<string, array<int, DeliveryStatus>> */
    protected array $allowedTransitions = [
        DeliveryStatus::Pending->value => [
            DeliveryStatus::Dispatched,
            DeliveryStatus::Failed,
        ],
        DeliveryStatus::Dispatched->value => [
            DeliveryStatus::InTransit,
            DeliveryStatus::Delivered,
            DeliveryStatus::Failed,
        ],
        DeliveryStatus::InTransit->value => [
            DeliveryStatus::Received,
            DeliveryStatus::Delivered,
            DeliveryStatus::Failed,
        ],
        DeliveryStatus::Received->value => [
            DeliveryStatus::Delivered,
        ],
        DeliveryStatus::Failed->value => [
            DeliveryStatus::Pending,
        ],
    ];

    /** @var array<int, DeliveryStatus> */
    protected array $terminalStates = [
        DeliveryStatus::Delivered,
    ];

    protected function entityName(): string
    {
        return 'delivery';
    }

    protected function stateEnumClass(): string
    {
        return DeliveryStatus::class;
    }
}
