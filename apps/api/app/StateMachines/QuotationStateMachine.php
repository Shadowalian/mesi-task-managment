<?php

namespace App\StateMachines;

use App\Enums\QuotationStatus;

class QuotationStateMachine extends StateMachine
{
    /** @var array<string, array<int, QuotationStatus>> */
    protected array $allowedTransitions = [
        QuotationStatus::Draft->value => [
            QuotationStatus::Sent,
            QuotationStatus::Expired,
        ],
        QuotationStatus::Sent->value => [
            QuotationStatus::Accepted,
            QuotationStatus::Rejected,
            QuotationStatus::Expired,
        ],
    ];

    /** @var array<int, QuotationStatus> */
    protected array $terminalStates = [
        QuotationStatus::Accepted,
        QuotationStatus::Rejected,
        QuotationStatus::Expired,
    ];

    protected function entityName(): string
    {
        return 'quotation';
    }

    protected function stateEnumClass(): string
    {
        return QuotationStatus::class;
    }
}
