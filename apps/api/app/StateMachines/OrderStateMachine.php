<?php

namespace App\StateMachines;

use App\Enums\OrderStatus;

class OrderStateMachine extends StateMachine
{
    /** @var array<string, array<int, OrderStatus>> */
    protected array $allowedTransitions = [
        OrderStatus::Draft->value => [
            OrderStatus::Quotation,
            OrderStatus::Cancelled,
        ],
        OrderStatus::Quotation->value => [
            OrderStatus::PendingPayment,
            OrderStatus::Cancelled,
        ],
        OrderStatus::PendingPayment->value => [
            OrderStatus::Confirmed,
            OrderStatus::Cancelled,
        ],
        OrderStatus::Confirmed->value => [
            OrderStatus::WaitingDesign,
            OrderStatus::WaitingProduction,
            OrderStatus::Cancelled,
        ],
        OrderStatus::WaitingDesign->value => [
            OrderStatus::Designing,
            OrderStatus::DesignApproved,
            OrderStatus::Cancelled,
        ],
        OrderStatus::Designing->value => [
            OrderStatus::RevisionRequested,
            OrderStatus::DesignApproved,
            OrderStatus::Cancelled,
        ],
        OrderStatus::RevisionRequested->value => [
            OrderStatus::Designing,
            OrderStatus::DesignApproved,
            OrderStatus::Cancelled,
        ],
        OrderStatus::DesignApproved->value => [
            OrderStatus::WaitingProduction,
            OrderStatus::Cancelled,
        ],
        OrderStatus::WaitingProduction->value => [
            OrderStatus::Printing,
            OrderStatus::Cancelled,
        ],
        OrderStatus::Printing->value => [
            OrderStatus::Finishing,
            OrderStatus::Cancelled,
        ],
        OrderStatus::Finishing->value => [
            OrderStatus::QualityCheck,
            OrderStatus::Cancelled,
        ],
        OrderStatus::QualityCheck->value => [
            OrderStatus::Packaging,
            OrderStatus::Printing,
            OrderStatus::Cancelled,
        ],
        OrderStatus::Packaging->value => [
            OrderStatus::ReadyForPickup,
            OrderStatus::Cancelled,
        ],
        OrderStatus::ReadyForPickup->value => [
            OrderStatus::Delivered,
            OrderStatus::Cancelled,
        ],
        OrderStatus::Delivered->value => [
            OrderStatus::Completed,
        ],
    ];

    /** @var array<int, OrderStatus> */
    protected array $terminalStates = [
        OrderStatus::Cancelled,
        OrderStatus::Completed,
    ];

    protected function entityName(): string
    {
        return 'order';
    }

    protected function stateEnumClass(): string
    {
        return OrderStatus::class;
    }
}
