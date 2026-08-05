<?php

namespace App\StateMachines;

use App\Enums\DesignVersionStatus;

class DesignVersionStateMachine extends StateMachine
{
    /** @var array<string, array<int, DesignVersionStatus>> */
    protected array $allowedTransitions = [
        DesignVersionStatus::Draft->value => [
            DesignVersionStatus::Submitted,
            DesignVersionStatus::Superseded,
        ],
        DesignVersionStatus::Submitted->value => [
            DesignVersionStatus::UnderReview,
            DesignVersionStatus::Approved,
            DesignVersionStatus::Rejected,
            DesignVersionStatus::Superseded,
        ],
        DesignVersionStatus::UnderReview->value => [
            DesignVersionStatus::Approved,
            DesignVersionStatus::Rejected,
            DesignVersionStatus::Superseded,
        ],
        DesignVersionStatus::Approved->value => [
            DesignVersionStatus::Superseded,
        ],
        DesignVersionStatus::Rejected->value => [
            DesignVersionStatus::Superseded,
        ],
    ];

    /** @var array<int, DesignVersionStatus> */
    protected array $terminalStates = [
        DesignVersionStatus::Superseded,
    ];

    protected function entityName(): string
    {
        return 'design version';
    }

    protected function stateEnumClass(): string
    {
        return DesignVersionStatus::class;
    }
}
