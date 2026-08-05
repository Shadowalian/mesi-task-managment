<?php

namespace App\StateMachines;

use App\Enums\DesignRequestStatus;

class DesignRequestStateMachine extends StateMachine
{
    /** @var array<string, array<int, DesignRequestStatus>> */
    protected array $allowedTransitions = [
        DesignRequestStatus::Pending->value => [
            DesignRequestStatus::Assigned,
            DesignRequestStatus::Cancelled,
        ],
        DesignRequestStatus::Assigned->value => [
            DesignRequestStatus::InProgress,
            DesignRequestStatus::Cancelled,
        ],
        DesignRequestStatus::InProgress->value => [
            DesignRequestStatus::SubmittedForReview,
            DesignRequestStatus::Cancelled,
        ],
        DesignRequestStatus::SubmittedForReview->value => [
            DesignRequestStatus::ChangesRequested,
            DesignRequestStatus::Approved,
            DesignRequestStatus::Cancelled,
        ],
        DesignRequestStatus::ChangesRequested->value => [
            DesignRequestStatus::InProgress,
            DesignRequestStatus::Cancelled,
        ],
    ];

    /** @var array<int, DesignRequestStatus> */
    protected array $terminalStates = [
        DesignRequestStatus::Approved,
        DesignRequestStatus::Cancelled,
    ];

    protected function entityName(): string
    {
        return 'design request';
    }

    protected function stateEnumClass(): string
    {
        return DesignRequestStatus::class;
    }
}
