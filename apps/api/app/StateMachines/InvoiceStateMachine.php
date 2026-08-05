<?php

namespace App\StateMachines;

use App\Enums\InvoiceStatus;

class InvoiceStateMachine extends StateMachine
{
    /** @var array<string, array<int, InvoiceStatus>> */
    protected array $allowedTransitions = [
        InvoiceStatus::Draft->value => [
            InvoiceStatus::Issued,
            InvoiceStatus::Void,
        ],
        InvoiceStatus::Issued->value => [
            InvoiceStatus::PartiallyPaid,
            InvoiceStatus::Paid,
            InvoiceStatus::Void,
        ],
        InvoiceStatus::PartiallyPaid->value => [
            InvoiceStatus::Paid,
            InvoiceStatus::Void,
        ],
        InvoiceStatus::Paid->value => [
            InvoiceStatus::Refunded,
        ],
    ];

    /** @var array<int, InvoiceStatus> */
    protected array $terminalStates = [
        InvoiceStatus::Void,
        InvoiceStatus::Refunded,
    ];

    protected function entityName(): string
    {
        return 'invoice';
    }

    protected function stateEnumClass(): string
    {
        return InvoiceStatus::class;
    }
}
